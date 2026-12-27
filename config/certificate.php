<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configurações Institucionais de Certificados e Assinatura Digital
    |--------------------------------------------------------------------------
    |
    | Define a identidade oficial impressa nos certificados de conclusão de curso
    | emitidos pelo Centro de Formação, bem como os dados da assinatura digital
    | do Director apresentados na aba dedicada do certificado.
    |
    */

    'institution_name' => env('CERTIFICATE_INSTITUTION_NAME', 'Centro de Formação Profissional MH,LDA'),
    'brand_name' => env('CERTIFICATE_BRAND_NAME', 'Academia'),
    'city' => env('CERTIFICATE_CITY', 'Luanda'),
    'country' => env('CERTIFICATE_COUNTRY', 'Angola'),

    'director_name' => env('CERTIFICATE_DIRECTOR_NAME', 'Mateus Sebastião'),
    'director_title' => env('CERTIFICATE_DIRECTOR_TITLE', 'Director-Geral'),

    // Caminho relativo em `public/` para uma imagem opcional de assinatura (ex.: images/director-signature.png).
    // Quando vazio ou inexistente, é apresentada a assinatura digital vectorial institucional.
    'director_signature_image' => env('CERTIFICATE_DIRECTOR_SIGNATURE_IMAGE'),
];
