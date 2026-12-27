<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Modelo de Curso (`Course`).
 *
 * Define o catálogo formativo do centro (nome, carga horária, valor da propina e estado)
 * e expõe relações com turmas, inscrições e matrículas usadas nos relatórios de adesão.
 */
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory, SoftDeletes;

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'courses';

    /** Identificadores estáveis das áreas formativas dos cursos. */
    public const AREA_TECHNOLOGY = 'tecnologia';

    public const AREA_ADMINISTRATION = 'administracao';

    public const AREA_OTHER = 'diversos';

    /**
     * Áreas formativas disponíveis para classificação e filtragem de cursos no site.
     *
     * @var array<string, string>
     */
    public const AREAS = [
        self::AREA_TECHNOLOGY => 'Tecnologia',
        self::AREA_ADMINISTRATION => 'Administração',
        self::AREA_OTHER => 'Diversos',
    ];

    /** Identificadores estáveis das unidades de duração dos cursos. */
    public const DURATION_UNIT_WEEKS = 'weeks';

    public const DURATION_UNIT_MONTHS = 'months';

    /** Limite máximo permitido em semanas; acima deste valor deve usar-se meses. */
    public const MAX_DURATION_WEEKS = 12;

    /**
     * Unidades de tempo suportadas para a carga horária / duração dos cursos.
     *
     * @var array<string, string>
     */
    public const DURATION_UNITS = [
        self::DURATION_UNIT_WEEKS => 'Semanas',
        self::DURATION_UNIT_MONTHS => 'Meses',
    ];

    /** Valores predefinidos para atributos não preenchidos explicitamente. */
    protected $attributes = [
        'duration_unit' => self::DURATION_UNIT_WEEKS,
    ];

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'name',
        'area',
        'description',
        'duration',
        'duration_unit',
        'status',
        'value',
        'image',
    ];

    /** Conversões automáticas de tipos para atributos do modelo. */
    protected $casts = [
        'status' => 'boolean',
        'value' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];

    /**
     * Turmas abertas/criadas para este curso.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /**
     * Inscrições (candidaturas) registadas para este curso.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Matrículas associadas a este curso por intermédio das inscrições.
     */
    public function registrations(): HasManyThrough
    {
        return $this->hasManyThrough(Registration::class, Enrollment::class);
    }

    /**
     * Resolve o caminho relativo da imagem de capa associada ao curso.
     *
     * A capa é resolvida dinamicamente em quatro níveis de prioridade:
     * 1. Imagem carregada e guardada na coluna `image` (armazenada em `storage/app/public/courses/`);
     * 2. Ficheiro personalizado em `public/site/img/courses/{slug}.{ext}` com o slug exacto do curso;
     * 3. Correspondência automática por palavras-chave no mapa temático (`$themeMap`);
     * 4. Imagem genérica predefinida (`site/img/courses/general-training.jpg`).
     */
    public function coverImagePath(): string
    {
        // 1. Prioriza a imagem carregada directamente no registo do curso.
        if (is_string($this->image) && trim($this->image) !== '') {
            $storedImage = ltrim(trim($this->image), '/');

            if (str_starts_with($storedImage, 'storage/') || str_starts_with($storedImage, 'site/')) {
                return $storedImage;
            }

            return "storage/{$storedImage}";
        }

        $name = (string) ($this->name ?? '');
        $slug = Str::slug($name);

        // 2. Procura uma imagem específica com o slug exacto do nome do curso
        //    (ex.: "Desenvolvimento Web" -> `public/site/img/courses/desenvolvimento-web.jpg`).
        if ($slug !== '' && function_exists('app') && app()->bound('path.public')) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
                $customRelativePath = "site/img/courses/{$slug}.{$extension}";
                if (file_exists(public_path($customRelativePath))) {
                    return $customRelativePath;
                }
            }
        }

        // 2. Remove acentos e converte o nome para minúsculas para facilitar a pesquisa por palavras-chave.
        $normalized = Str::lower(Str::ascii($name));

        /**
         * Mapa temático: associa cada ficheiro de capa existente em `public/site/img/courses/`
         * a um conjunto de palavras-chave da respectiva área formativa.
         *
         * @var array<string, list<string>> $themeMap
         */
        $themeMap = [
            'cybersecurity.jpg' => [
                'ciber', 'seguranca', 'security', 'proteccao de dados', 'protecao de dados',
                'hacking', 'pentest', 'auditoria', 'forense', 'firewall',
            ],
            'networking.jpg' => [
                'rede', 'cisco', 'ccna', 'ccnp', 'mikrotik', 'servidor', 'server',
                'linux', 'telecom', 'infra', 'cloud', 'aws', 'azure', 'devops',
            ],
            'data-analytics.jpg' => [
                'excel', 'power bi', 'powerbi', 'analise de dados', 'dados', 'analytics',
                'estatistica', 'sql', 'base de dados', 'bases de dados', 'folha de calculo', 'dashboard',
            ],
            'design-ux.jpg' => [
                'design', 'ux', 'ui', 'figma', 'photoshop', 'illustrator', 'corel',
                'multimedia', 'video', 'fotografia', 'grafico', 'autocad', 'arquitectura',
            ],
            'web-development.jpg' => [
                'desenvolvimento', 'web', 'laravel', 'php', 'programacao', 'software',
                'full-stack', 'fullstack', 'frontend', 'backend', 'python', 'java',
                'javascript', 'react', 'node', 'mobile', 'flutter', 'codigo',
            ],
            'hardware-maintenance.jpg' => [
                'hardware', 'manutencao', 'computadores', 'reparacao', 'electronica',
                'eletronica', 'electricidade', 'eletricidade', 'suporte tecnico', 'helpdesk', 'montagem',
            ],
            'office-informatics.jpg' => [
                'informatica', 'optica do utilizador', 'office', 'word', 'powerpoint',
                'secretariado', 'produtividade', 'computacao', 'windows',
            ],
            'business-management.jpg' => [
                'contabilidade', 'financas', 'gestao', 'administracao', 'recursos humanos',
                'marketing', 'vendas', 'empreendedorismo', 'economia', 'fiscal',
                'projecto', 'projeto', 'logistica', 'negocio', 'comercial', 'ingles', 'frances', 'lingua',
            ],
        ];

        // Percorre os temas por ordem e devolve a primeira imagem cuja palavra-chave coincida com o nome do curso.
        foreach ($themeMap as $filename => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($normalized, $keyword)) {
                    return "site/img/courses/{$filename}";
                }
            }
        }

        // 3. Alternativa final (fallback) usada quando nenhuma regra anterior coincide.
        return 'site/img/courses/general-training.jpg';
    }

    /**
     * Devolve o URL público completo da imagem de capa do curso usando `asset()`,
     * pronto para ser colocado no atributo `src` das tags `<img>` ou enviado em JSON.
     */
    public function coverImageUrl(): string
    {
        if (is_string($this->image) && preg_match('#^https?://#i', trim($this->image)) === 1) {
            return trim($this->image);
        }

        return asset($this->coverImagePath());
    }

    /**
     * Resolve a chave da área formativa do curso (`tecnologia`, `administracao` ou `diversos`).
     *
     * Prioriza a área guardada explicitamente na coluna `area`; quando está vazia
     * (registos antigos ou criados sem área), classifica automaticamente a partir
     * do nome e descrição do curso.
     */
    public function resolvedArea(): string
    {
        if (is_string($this->area)) {
            $explicitArea = Str::lower(trim($this->area));

            if (array_key_exists($explicitArea, self::AREAS)) {
                return $explicitArea;
            }
        }

        $haystack = Str::lower(Str::ascii(trim(((string) ($this->name ?? '')).' '.((string) ($this->description ?? '')))));

        $technologyKeywords = [
            'ciber', 'seguranca informatica', 'proteccao de dados', 'protecao de dados',
            'hacking', 'pentest', 'forense', 'firewall',
            'redes de computadores', 'redes cisco', 'administracao de redes', 'cisco', 'ccna', 'ccnp', 'mikrotik',
            'servidor', 'server', 'sistemas linux', 'linux', 'telecom', 'infra-estrutura', 'infraestrutura',
            'cloud', 'aws', 'azure', 'devops',
            'excel', 'power bi', 'powerbi', 'analise de dados', 'base de dados', 'bases de dados',
            'sql', 'analytics', 'dashboard',
            'design', 'ux', 'ui', 'figma', 'photoshop', 'illustrator', 'corel', 'multimedia', 'autocad',
            'desenvolvimento', 'web', 'laravel', 'php', 'programacao', 'software', 'full-stack', 'fullstack',
            'frontend', 'backend', 'python', 'java', 'javascript', 'react', 'node', 'mobile', 'flutter', 'codigo',
            'hardware', 'manutencao de computadores', 'computadores', 'electronica', 'eletronica',
            'suporte tecnico', 'helpdesk',
            'informatica', 'optica do utilizador', 'office', 'word', 'powerpoint', 'computacao', 'windows', 'tecnologia',
        ];

        foreach ($technologyKeywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return self::AREA_TECHNOLOGY;
            }
        }

        $administrationKeywords = [
            'contabilidade', 'financas', 'gestao', 'administracao', 'recursos humanos',
            'marketing', 'vendas', 'empreendedorismo', 'economia', 'fiscal',
            'projecto', 'projeto', 'logistica', 'negocio', 'comercial', 'secretariado',
            'auditoria', 'lideranca', 'direito', 'empresarial',
        ];

        foreach ($administrationKeywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return self::AREA_ADMINISTRATION;
            }
        }

        return self::AREA_OTHER;
    }

    /**
     * Devolve o rótulo legível da área formativa do curso.
     */
    public function areaLabel(): string
    {
        return self::AREAS[$this->resolvedArea()] ?? self::AREAS[self::AREA_OTHER];
    }

    /**
     * Resolve a unidade de duração válida do curso (`weeks` ou `months`).
     */
    public function resolvedDurationUnit(): string
    {
        if (is_string($this->duration_unit)) {
            $unit = Str::lower(trim($this->duration_unit));

            if (array_key_exists($unit, self::DURATION_UNITS)) {
                return $unit;
            }
        }

        return self::DURATION_UNIT_WEEKS;
    }

    /**
     * Formata a carga horária com o singular/plural correcto da unidade seleccionada
     * (ex.: "1 semana", "4 semanas", "1 mês", "3 meses" ou capitalizado: "1 Semana", "4 Semanas", "1 Mês", "3 Meses").
     */
    public function formattedDuration(bool $capitalized = false): string
    {
        $amount = (int) $this->duration;
        $isSingular = $amount === 1;

        $unitLabel = match ($this->resolvedDurationUnit()) {
            self::DURATION_UNIT_MONTHS => $isSingular ? ($capitalized ? 'Mês' : 'mês') : ($capitalized ? 'Meses' : 'meses'),
            default => $isSingular ? ($capitalized ? 'Semana' : 'semana') : ($capitalized ? 'Semanas' : 'semanas'),
        };

        return "{$amount} {$unitLabel}";
    }

    /**
     * Formata a duração de forma compacta para badges ou selectores (ex.: "4 semanas", "3 meses").
     */
    public function shortDuration(): string
    {
        return $this->formattedDuration();
    }

    /**
     * Converte a duração para um valor comparável (em dias) para ordenação consistente no catálogo.
     */
    public function durationInHoursForSorting(): int
    {
        $amount = (int) $this->duration;

        return match ($this->resolvedDurationUnit()) {
            self::DURATION_UNIT_MONTHS => $amount * 30,
            default => $amount * 7,
        };
    }
}
