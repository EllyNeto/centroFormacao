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
     * Procura primeiro um ficheiro com o slug exacto do curso em `public/site/img/courses/`
     * e, em alternativa, associa automaticamente à imagem temática correspondente à área.
     */
    public function coverImagePath(): string
    {
        $name = (string) ($this->name ?? '');
        $slug = Str::slug($name);

        if ($slug !== '' && function_exists('app') && app()->bound('path.public')) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
                $customRelativePath = "site/img/courses/{$slug}.{$extension}";
                if (file_exists(public_path($customRelativePath))) {
                    return $customRelativePath;
                }
            }
        }

        $normalized = Str::lower(Str::ascii($name));

        /** @var array<string, list<string>> $themeMap */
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

        foreach ($themeMap as $filename => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($normalized, $keyword)) {
                    return "site/img/courses/{$filename}";
                }
            }
        }

        return 'site/img/courses/general-training.jpg';
    }

    /**
     * Devolve o URL público da imagem de capa associada ao nome do curso.
     */
    public function coverImageUrl(): string
    {
        return asset($this->coverImagePath());
    }
}
