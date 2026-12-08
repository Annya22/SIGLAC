<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proveedor OCR
    |--------------------------------------------------------------------------
    |
    | Proveedores previstos:
    |
    | disabled: reconocimiento OCR deshabilitado.
    | tesseract: procesamiento OCR local mediante Tesseract y Poppler.
    | textract: procesamiento mediante Amazon Textract.
    |
    | El registro manual permanece disponible
    | independientemente del proveedor seleccionado.
    |
    */

    'driver' => env('OCR_DRIVER', 'disabled'),

    /*
    |--------------------------------------------------------------------------
    | Configuración de Tesseract OCR
    |--------------------------------------------------------------------------
    |
    | Tesseract permite realizar el reconocimiento documental
    | de manera local, sin servicios externos ni credenciales AWS.
    |
    | Poppler permite obtener información de los documentos PDF
    | y convertir sus páginas en imágenes para el reconocimiento.
    |
    */

    'tesseract' => [

        /*
        |--------------------------------------------------------------------------
        | Ejecutables de procesamiento local
        |--------------------------------------------------------------------------
        */

        'executable' => env(
            'OCR_TESSERACT_EXECUTABLE',
            'C:/Program Files/Tesseract-OCR/tesseract.exe'
        ),

        'tessdata_path' => env(
            'OCR_TESSERACT_TESSDATA_PATH',
            'C:/Program Files/Tesseract-OCR/tessdata'
        ),

        'pdftoppm_executable' => env(
            'OCR_PDFTOPPM_EXECUTABLE',
            'pdftoppm'
        ),

        'pdfinfo_executable' => env(
            'OCR_PDFINFO_EXECUTABLE',
            'pdfinfo'
        ),

        'pdftotext_executable' => env(
            'OCR_PDFTOTEXT_EXECUTABLE',
            'pdftotext'
        ),

        /*
        |--------------------------------------------------------------------------
        | Parámetros de reconocimiento
        |--------------------------------------------------------------------------
        */

        'language' => env(
            'OCR_TESSERACT_LANGUAGE',
            'spa'
        ),

        'oem' => (int) env(
            'OCR_TESSERACT_OEM',
            1
        ),

        'psm' => (int) env(
            'OCR_TESSERACT_PSM',
            3
        ),

        'dpi' => (int) env(
            'OCR_TESSERACT_DPI',
            300
        ),

        /*
        |--------------------------------------------------------------------------
        | Límites de procesamiento documental
        |--------------------------------------------------------------------------
        */

        'max_file_size_bytes' => (int) env(
            'OCR_TESSERACT_MAX_FILE_SIZE_BYTES',
            20971520
        ),

        'max_pages' => (int) env(
            'OCR_TESSERACT_MAX_PAGES',
            50
        ),

        'max_image_pixels' => (int) env(
            'OCR_TESSERACT_MAX_IMAGE_PIXELS',
            25000000
        ),

        'max_output_bytes' => (int) env(
            'OCR_TESSERACT_MAX_OUTPUT_BYTES',
            8388608
        ),

        /*
        |--------------------------------------------------------------------------
        | Tiempos máximos de ejecución
        |--------------------------------------------------------------------------
        |
        | Todos los tiempos se expresan en segundos.
        |
        | El tiempo total de procesamiento deberá permanecer
        | por debajo del tiempo máximo del trabajo OCR.
        |
        */

        'timeout' => (int) env(
            'OCR_TESSERACT_TIMEOUT',
            120
        ),

        'pdfinfo_timeout' => (int) env(
            'OCR_PDFINFO_TIMEOUT',
            30
        ),

        'conversion_timeout' => (int) env(
            'OCR_PDF_CONVERSION_TIMEOUT',
            120
        ),

        'max_processing_seconds' => (int) env(
            'OCR_TESSERACT_MAX_PROCESSING_SECONDS',
            1800
        ),

        /*
        |--------------------------------------------------------------------------
        | Almacenamiento temporal privado
        |--------------------------------------------------------------------------
        |
        | Las imágenes generadas durante el procesamiento
        | no deberán almacenarse en directorios públicos.
        |
        */

        'temporary_path' => env(
            'OCR_TESSERACT_TEMPORARY_PATH',
            storage_path('app/private/ocr-temporal')
        ),

    ],

    /*
    |--------------------------------------------------------------------------
    | Configuración de Amazon Textract
    |--------------------------------------------------------------------------
    */

    'textract' => [

        'region' => env(
            'AWS_TEXTRACT_REGION',
            env('AWS_DEFAULT_REGION', 'us-east-1')
        ),

        'bucket' => env('AWS_TEXTRACT_BUCKET'),

        'prefix' => env(
            'AWS_TEXTRACT_PREFIX',
            'siglac/ocr'
        ),

        'delete_after_processing' => env(
            'AWS_TEXTRACT_DELETE_AFTER_PROCESSING',
            true
        ),

        'feature_types' => [
            'TABLES',
            'FORMS',
        ],

        'connect_timeout' => 10,

        'timeout' => 60,

    ],

    /*
    |--------------------------------------------------------------------------
    | Formatos documentales admitidos
    |--------------------------------------------------------------------------
    */

    'allowed_mime_types' => [

        'application/pdf',

        'image/jpeg',

        'image/png',

    ],

    /*
    |--------------------------------------------------------------------------
    | Confianza mínima para la revisión
    |--------------------------------------------------------------------------
    |
    | Los campos con una confianza inferior al valor
    | establecido deberán recibir especial atención
    | durante la revisión documental.
    |
    */

    'minimum_confidence' => (int) env(
        'OCR_MINIMUM_CONFIDENCE',
        80
    ),

];