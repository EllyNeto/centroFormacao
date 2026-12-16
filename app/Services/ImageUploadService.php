<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Serviço de upload e gestão de imagens para perfis de utilizadores e candidatos.
 *
 * Centraliza a lógica de armazenamento de ficheiros de imagem que antes estava
 * duplicada entre `teacherController` e `enrollmentController`, garantindo:
 * - Substituição segura da imagem anterior quando um novo ficheiro é enviado;
 * - Armazenamento no disco público com nomes de diretório específicos por entidade;
 * - Validação implícita através do objecto `UploadedFile` do Laravel.
 */
final class ImageUploadService
{
    /**
     * Processa o campo de imagem de um pedido HTTP validado.
     *
     * - Se não houver novo ficheiro, remove a chave `image` do array validado
     *   (mantendo o valor já existente na base de dados).
     *   Quando `$currentImage` é fornecido (edição), esse valor é preservado.
     * - Se houver novo ficheiro, apaga a imagem anterior do disco público (quando
     *   existir) e armazena o novo ficheiro, devolvendo o caminho relativo.
     *
     * @param  array<string, mixed>  $validated  Dados já validados pelo Form Request.
     * @return array<string, mixed>
     */
    public function handleImageUpload(Request $request, array $validated, ?string $currentImage = null, string $directory = 'uploads'): array
    {
        if (! $request->hasFile('image') || ! $request->file('image')->isValid()) {
            unset($validated['image']);

            if ($currentImage !== null) {
                $validated['image'] = $currentImage;
            }

            return $validated;
        }

        if ($currentImage !== null && Storage::disk('public')->exists($currentImage)) {
            Storage::disk('public')->delete($currentImage);
        }

        $validated['image'] = $request->file('image')->store($directory, 'public');

        return $validated;
    }
}
