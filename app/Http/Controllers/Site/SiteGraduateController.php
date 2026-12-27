<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\LookupPublicGraduateRequest;
use App\Models\Registration;
use App\Support\QrCodeSvg;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Controlador Público de Pesquisa de Finalistas e Emissão/Verificação de Certificados (`SiteGraduateController`).
 *
 * Permite aos finalistas pesquisarem a sua conclusão de curso, imprimirem o certificado oficial
 * com código QR de autenticidade e aba de assinatura digital do Director, e permite a qualquer
 * entidade comprovar a autenticidade de um certificado mediante leitura do QR Code.
 */
class SiteGraduateController extends Controller
{
    /**
     * Exibe a página pública de pesquisa de finalistas e emissão de certificados.
     */
    public function index(Request $request): View
    {
        $initialQuery = trim($request->string('query')->toString());
        $totalGraduates = Registration::query()->graduates()->count();

        return view('site.graduate.index', compact('initialQuery', 'totalGraduates'));
    }

    /**
     * Pesquisa finalistas (matrícula confirmada numa turma concluída) por nome,
     * número de estudante, código de matrícula/certificado ou número do documento.
     */
    public function lookup(LookupPublicGraduateRequest $request): JsonResponse|RedirectResponse
    {
        // Converte o prefixo do certificado (`CERT-`) para o código de matrícula (`MAT-`) na pesquisa na base de dados
        $rawTerm = (string) $request->validated('query');
        $codeTerm = $request->normalizedCodeTerm();
        $registrationCodeTerm = str_starts_with($codeTerm, 'CERT-')
            ? 'MAT-'.substr($codeTerm, 5)
            : $codeTerm;

        $escapedRaw = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $rawTerm);
        $likeRaw = '%'.$escapedRaw.'%';
        $hasRegistrationCode = Schema::hasColumn('registrations', 'registration_code');

        $graduates = Registration::query()
            ->graduates()
            ->with([
                'enrollment.course:id,name,duration,duration_unit',
                'room:id,name,course_id,teacher_id,shift,status,start_date,end_date',
                'room.course:id,name,duration,duration_unit',
                'room.teacher:id,name',
            ])
            ->where(function ($query) use ($likeRaw, $codeTerm, $registrationCodeTerm, $hasRegistrationCode): void {
                $query->where('student_number', $codeTerm)
                    ->orWhere('student_number', 'like', $likeRaw);

                if ($hasRegistrationCode) {
                    $query->orWhere('registration_code', $registrationCodeTerm)
                        ->orWhere('registration_code', 'like', $likeRaw);
                }

                $query->orWhereHas('enrollment', function ($enrollmentQuery) use ($likeRaw, $codeTerm): void {
                    $enrollmentQuery->where('number_of_identify', $codeTerm)
                        ->orWhere('name', 'like', $likeRaw);
                });
            })
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        // Garante também correspondência exacta quando o registo ainda usa o código de certificado derivado.
        if ($graduates->isEmpty() && (str_starts_with($codeTerm, 'CERT-') || str_starts_with($codeTerm, 'MAT-'))) {
            $directMatch = Registration::findGraduateByCertificateCode($codeTerm);
            if ($directMatch !== null) {
                $graduates = collect([$directMatch]);
            }
        }

        if ($graduates->isEmpty()) {
            $notFoundMessage = 'Não encontrámos nenhum finalista com os dados informados. Confirme se a turma já foi concluída e verifique o nome, documento ou código.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $notFoundMessage,
                ], 404);
            }

            return redirect()
                ->route('site.graduates.index')
                ->withInput()
                ->with('error', $notFoundMessage);
        }

        $items = $graduates->map(static function (Registration $graduate): array {
            $course = $graduate->enrollment?->course ?? $graduate->room?->course;
            $certificateCode = $graduate->certificateCode();
            $hash = $graduate->certificateVerificationHash();

            return [
                'certificate_code' => $certificateCode,
                'student_number' => $graduate->student_number ?: $graduate->formattedCode(),
                'name' => $graduate->enrollment?->name ?? 'Finalista',
                'document_label' => $graduate->enrollment?->documentTypeLabel(true) ?? 'BI',
                'document_number' => $graduate->enrollment?->number_of_identify ?? '—',
                'course_name' => $course?->name ?? 'Curso não disponível',
                'course_duration_label' => $course?->formattedDuration(true) ?? '—',
                'room_name' => $graduate->room?->name ?? '—',
                'academic_year' => $graduate->academic_year,
                'completed_at' => $graduate->certificateCompletionDate()->format('d/m/Y'),
                'print_url' => route('site.certificates.print', [
                    'code' => $certificateCode,
                    'hash' => $hash,
                ]),
                'verify_url' => route('site.certificates.verify', [
                    'code' => $certificateCode,
                    'hash' => $hash,
                ]),
            ];
        })->values()->all();

        $successMessage = count($items) === 1
            ? 'Finalista encontrado com sucesso! Pode imprimir imediatamente o certificado oficial.'
            : 'Encontrámos '.count($items).' registos de finalistas correspondentes à sua pesquisa.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'graduate' => $items[0],
                'graduates' => $items,
            ]);
        }

        return redirect()
            ->route('site.graduates.index')
            ->withInput()
            ->with('success', $successMessage)
            ->with('graduate_results', $items);
    }

    /**
     * Exibe o certificado oficial imprimível em A4 com QR Code de autenticidade
     * e aba dedicada à assinatura digital do Director.
     */
    public function printCertificate(Request $request, string $code): View
    {
        $graduate = Registration::findGraduateByCertificateCode($code);

        if ($graduate === null) {
            abort(404, 'Certificado não encontrado.');
        }

        $providedHash = $request->string('hash')->toString();
        if (! $graduate->hasValidCertificateHash($providedHash)) {
            abort(403, 'Acesso não autorizado para emissão deste certificado.');
        }

        return self::renderCertificateView(
            graduate: $graduate,
            backUrl: route('site.graduates.index'),
            backLabel: 'Voltar à Pesquisa de Finalistas',
        );
    }

    /**
     * Página pública de comprovação de autenticidade aberta ao ler o QR Code do certificado.
     */
    public function verifyCertificate(Request $request, string $code): View
    {
        $normalizedCode = strtoupper(trim($code));
        $providedHash = trim($request->string('hash')->toString());
        $graduate = Registration::findGraduateByCertificateCode($normalizedCode);

        $isAuthentic = $graduate !== null
            && $providedHash !== ''
            && $graduate->hasValidCertificateHash($providedHash);

        $course = $graduate?->enrollment?->course ?? $graduate?->room?->course;

        return view('site.certificate.verify.index', [
            'isAuthentic' => $isAuthentic,
            'graduate' => $isAuthentic ? $graduate : null,
            'course' => $isAuthentic ? $course : null,
            'checkedCode' => $normalizedCode,
            'checkedHash' => $providedHash,
            'institutionName' => (string) config('certificate.institution_name'),
            'brandName' => (string) config('certificate.brand_name'),
            'directorName' => (string) config('certificate.director_name'),
            'directorTitle' => (string) config('certificate.director_title'),
        ]);
    }

    /**
     * Prepara todos os dados comuns (QR Code SVG, URL de verificação e assinatura digital)
     * e renderiza a vista partilhada de impressão do certificado.
     */
    public static function renderCertificateView(Registration $graduate, string $backUrl, string $backLabel): View
    {
        $graduate->loadMissing([
            'enrollment.course',
            'room.course',
            'room.teacher',
            'room.classroom',
        ]);

        // Constrói o URL público de comprovação e gera o respectivo QR Code vectorial (SVG)
        $course = $graduate->enrollment?->course ?? $graduate->room?->course;
        $certificateCode = $graduate->certificateCode();
        $verificationHash = $graduate->certificateVerificationHash();
        $verificationUrl = route('site.certificates.verify', [
            'code' => $certificateCode,
            'hash' => $verificationHash,
        ]);

        $qrCodeSvg = QrCodeSvg::render($verificationUrl, size: 124, quietZone: 3);

        // Usa uma imagem personalizada da assinatura do Director quando configurada; caso contrário usa SVG vectorial
        $signatureImageRelative = config('certificate.director_signature_image');
        $directorSignatureUrl = is_string($signatureImageRelative)
            && trim($signatureImageRelative) !== ''
            && file_exists(public_path(ltrim(trim($signatureImageRelative), '/')))
            ? asset(ltrim(trim($signatureImageRelative), '/'))
            : null;

        return view('admin.graduate.certificate.index', [
            'graduate' => $graduate,
            'course' => $course,
            'certificateCode' => $certificateCode,
            'verificationHash' => $verificationHash,
            'formattedHash' => $graduate->formattedCertificateHash(),
            'verificationUrl' => $verificationUrl,
            'qrCodeSvg' => $qrCodeSvg,
            'completionDate' => $graduate->certificateCompletionDate(),
            'institutionName' => (string) config('certificate.institution_name'),
            'brandName' => (string) config('certificate.brand_name'),
            'institutionCity' => (string) config('certificate.city'),
            'directorName' => (string) config('certificate.director_name'),
            'directorTitle' => (string) config('certificate.director_title'),
            'directorSignatureUrl' => $directorSignatureUrl,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }
}
