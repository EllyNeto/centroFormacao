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

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'name',
        'description',
        'duration',
        'status',
        'value',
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
     * Resolve o caminho relativo da imagem de capa associada ao nome do curso.
     *
     * Como a tabela `courses` não possui coluna própria para imagem, a capa é
     * resolvida dinamicamente em três níveis de prioridade:
     * 1. Ficheiro personalizado em `public/site/img/courses/{slug}.{ext}` com o slug exacto do curso;
     * 2. Correspondência automática por palavras-chave no mapa temático (`$themeMap`);
     * 3. Imagem genérica predefinida (`site/img/courses/general-training.jpg`).
     */
    public function coverImagePath(): string
    {
        $name = (string) ($this->name ?? '');
        $slug = Str::slug($name);

        // 1. Procura primeiro uma imagem específica com o slug exacto do nome do curso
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
        return asset($this->coverImagePath());
    }
}
