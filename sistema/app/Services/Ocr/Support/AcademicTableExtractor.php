<?php

namespace App\Services\Ocr\Support;

class AcademicTableExtractor
{
    /**
     * Complementar la extracción documental
     * con información de tablas académicas.
     *
     * Ningún resultado se registra automáticamente
     * en las tablas definitivas de SIGLAC.
     */
    public function enrich(
        array $document,
        array $extracted
    ): array {

        $type = $extracted['document_type'] ?? '';

        $minimumConfidence = max(
            0,
            min(
                100,
                (int) config('ocr.minimum_confidence', 80)
            )
        );

        $students = [];
        $periods = [];
        $subjects = [];
        $failedCourses = [];
        $remediations = [];
        $warnings = $extracted['warnings'] ?? [];

        foreach ($document['tables'] ?? [] as $table) {

            $rows = $this->organizeRows($table);

            if ($rows === []) {
                continue;
            }

            if (
                in_array(
                    $type,
                    ['acta_historica', 'acta_subsanacion'],
                    true
                )
            ) {

                $result = $this->extractStudents(
                    $table,
                    $rows,
                    $minimumConfidence
                );

                foreach ($result as $student) {

                    $students[] = $student;

                    foreach ($student['subjects'] ?? [] as $subject) {

                        $subjects[] = $subject;

                        $explicitResult =
                            $subject['fields']['resultado']['value']
                            ?? null;

                        if (
                            $type === 'acta_historica'
                            && $explicitResult === 'desaprobado'
                        ) {
                            $failedCourses[] = $subject;
                        }

                        if ($type === 'acta_subsanacion') {
                            $remediations[] = $subject;
                        }
                    }
                }
            }

            if ($type === 'certificado_historico') {

                $result = $this->extractPeriods(
                    $table,
                    $rows,
                    $minimumConfidence
                );

                foreach ($result as $period) {
                    $periods[] = $period;
                }

                $certificateSubjects =
                    $this->extractCertificateSubjects(
                        $table,
                        $rows,
                        $result,
                        $minimumConfidence
                    );

                foreach ($certificateSubjects as $subject) {
                    $subjects[] = $subject;
                }
            }
        }

        /*
        | Si no se identificaron asignaturas en tablas,
        | intentar recuperar campos documentales explícitos.
        |
        | No se vinculan automáticamente con estudiantes.
        */

        if (
            $subjects === []
            && in_array(
                $type,
                [
                    'acta_historica',
                    'acta_subsanacion',
                    'certificado_historico',
                ],
                true
            )
        ) {

            $subjects = $this->extractExplicitSubjects(
                $document,
                $minimumConfidence
            );
        }

        if (
            in_array(
                $type,
                ['acta_historica', 'acta_subsanacion'],
                true
            )
            && $students === []
        ) {

            $warnings[] =
                'No se identificaron filas de estudiantes '
                . 'con encabezados suficientemente claros. '
                . 'Revise las tablas del documento manualmente.';
        }

        if (
            $type === 'certificado_historico'
            && $periods === []
        ) {

            $warnings[] =
                'No se identificaron periodos académicos '
                . 'con una estructura suficientemente clara. '
                . 'Revise el certificado manualmente.';
        }

        if (
            in_array(
                $type,
                [
                    'acta_historica',
                    'acta_subsanacion',
                    'certificado_historico',
                ],
                true
            )
            && $subjects === []
        ) {

            $warnings[] =
                'No se identificaron asignaturas o áreas '
                . 'curriculares con una estructura suficientemente '
                . 'clara. Revise el documento original.';
        }

        if ($subjects !== []) {

            $warnings[] =
                'Las asignaturas, calificaciones y resultados '
                . 'reconocidos requieren revisión humana. '
                . 'No se han registrado automáticamente '
                . 'en las tablas académicas definitivas.';
        }

        if ($failedCourses !== []) {

            $warnings[] =
                'Se identificaron posibles cursos desaprobados '
                . 'mediante resultados explícitos del documento. '
                . 'Confirme el estudiante y la asignatura.';
        }

        if ($remediations !== []) {

            $warnings[] =
                'Se identificaron posibles registros de '
                . 'subsanación. Deben verificarse sus antecedentes '
                . 'académicos antes del almacenamiento definitivo.';
        }

        $extracted['students'] = $students;

        $extracted['academic_periods'] = $periods;

        $extracted['subjects'] = $subjects;

        $extracted['failed_courses'] = $failedCourses;

        $extracted['remediations'] = $remediations;

        $extracted['warnings'] = array_values(
            array_unique($warnings)
        );

        return $extracted;
    }

    /*
    |--------------------------------------------------------------------------
    | Organizar las celdas por filas y columnas
    |--------------------------------------------------------------------------
    */

    private function organizeRows(array $table): array
    {
        $rows = [];

        foreach ($table['cells'] ?? [] as $cell) {

            $row = (int) ($cell['row'] ?? 0);

            $column = (int) ($cell['column'] ?? 0);

            if ($row < 1 || $column < 1) {
                continue;
            }

            $rows[$row][$column] = $cell;
        }

        ksort($rows);

        foreach ($rows as &$row) {
            ksort($row);
        }

        unset($row);

        return $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | Encabezados admitidos para estudiantes
    |--------------------------------------------------------------------------
    */

    private function studentHeaders(): array
    {
        return [

            'nombre_completo' => [
                'Apellidos y nombres',
                'Nombres y apellidos',
                'Apellidos y nombres del estudiante',
                'Nombre completo',
                'Nombre del estudiante',
                'Nombre del alumno',
                'Estudiante',
                'Alumno',
            ],

            'apellido_paterno' => [
                'Apellido paterno',
                'Primer apellido',
                'Ap. paterno',
            ],

            'apellido_materno' => [
                'Apellido materno',
                'Segundo apellido',
                'Ap. materno',
            ],

            'nombres' => [
                'Nombres',
                'Nombres del estudiante',
                'Nombres del alumno',
            ],

            'dni' => [
                'DNI',
                'D.N.I.',
                'Número de DNI',
                'Nro. DNI',
                'DNI del estudiante',
                'Documento nacional de identidad',
            ],

            'codigo_estudiante' => [
                'Código de estudiante',
                'Código del estudiante',
                'Código del alumno',
                'Código de matrícula',
                'Código modular del estudiante',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Encabezados admitidos para periodos académicos
    |--------------------------------------------------------------------------
    */

    private function periodHeaders(): array
    {
        return [

            'grado' => [
                'Grado',
                'Grados',
                'Grado académico',
                'Grado de estudios',
            ],

            'anio' => [
                'Año',
                'Años',
                'Año académico',
                'Año lectivo',
                'Año escolar',
                'Año de estudios',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Encabezados de información académica
    |--------------------------------------------------------------------------
    */

    private function academicHeaders(): array
    {
        return [

            'asignatura' => [
                'Asignatura',
                'Asignaturas',
                'Área',
                'Áreas',
                'Área curricular',
                'Áreas curriculares',
                'Curso',
                'Cursos',
                'Materia',
                'Materias',
                'Curso desaprobado',
                'Asignatura desaprobada',
                'Asignatura de subsanación',
            ],

            'calificacion' => [
                'Calificación',
                'Calificaciones',
                'Nota',
                'Notas',
                'Nota final',
                'Calificación final',
                'Nota de subsanación',
                'Calificación de subsanación',
                'Promedio final',
            ],

            'resultado' => [
                'Resultado',
                'Resultado final',
                'Resultado académico',
                'Resultado de evaluación',
                'Resultado de subsanación',
                'Situación final',
                'Situación académica',
                'Condición final',
            ],

            'observacion' => [
                'Observación',
                'Observaciones',
                'Observación académica',
            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Denominaciones curriculares reconocibles
    |--------------------------------------------------------------------------
    |
    | Estas denominaciones permiten identificar encabezados.
    | No representan identificadores de la tabla asignaturas.
    | No se crean asignaturas automáticamente.
    |
    */

    private function knownSubjects(): array
    {
        return [

            'Matemática',
            'Matemáticas',
            'Aritmética',
            'Álgebra',
            'Geometría',
            'Trigonometría',
            'Razonamiento matemático',
            'Comunicación',
            'Comunicación integral',
            'Lenguaje',
            'Lengua',
            'Lengua y literatura',
            'Lenguaje y literatura',
            'Literatura',
            'Castellano',
            'Gramática',
            'Lectura',
            'Escritura',
            'Razonamiento verbal',
            'Ciencia y ambiente',
            'Ciencia y tecnología',
            'Ciencia tecnología y ambiente',
            'Ciencias naturales',
            'Ciencias sociales',
            'Personal social',
            'Historia',
            'Historia del Perú',
            'Historia universal',
            'Historia geografía y economía',
            'Geografía',
            'Economía',
            'Educación cívica',
            'Formación ciudadana y cívica',
            'Desarrollo personal ciudadanía y cívica',
            'Persona familia y relaciones humanas',
            'Educación física',
            'Educación religiosa',
            'Religión',
            'Educación artística',
            'Arte',
            'Arte y cultura',
            'Música',
            'Dibujo',
            'Educación para el trabajo',
            'Educación laboral',
            'Formación laboral',
            'Educación técnica',
            'Inglés',
            'Idioma extranjero',
            'Quechua',
            'Aimara',
            'Física',
            'Química',
            'Biología',
            'Anatomía',
            'Botánica',
            'Zoología',
            'Filosofía',
            'Psicología',
            'Lógica',
            'Informática',
            'Computación',
            'Educación familiar',
            'Educación moral',
            'Educación sanitaria',
            'Higiene',
            'Caligrafía',
            'Ortografía',
            'Urbanidad',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Identificar columnas mediante encabezados explícitos
    |--------------------------------------------------------------------------
    */

    private function headerMap(
        array $row,
        array $definitions
    ): array {

        $map = [];

        foreach ($row as $column => $cell) {

            $label = $this->normalizeLabel(
                (string) ($cell['text'] ?? '')
            );

            if ($label === '') {
                continue;
            }

            foreach ($definitions as $field => $aliases) {

                $normalizedAliases = array_map(
                    fn (string $alias): string =>
                        $this->normalizeLabel($alias),
                    $aliases
                );

                if (
                    ! in_array(
                        $label,
                        $normalizedAliases,
                        true
                    )
                ) {
                    continue;
                }

                // No seleccionar arbitrariamente
                // entre dos columnas con el mismo significado.

                if (isset($map[$field])) {
                    return [];
                }

                $map[$field] = $column;

                break;
            }
        }

        return $map;
    }

    /*
    |--------------------------------------------------------------------------
    | Identificar columnas de asignaturas
    |--------------------------------------------------------------------------
    */

    private function subjectColumnMap(array $row): array
    {
        $map = [];

        $known = array_map(
            fn (string $subject): string =>
                $this->normalizeLabel($subject),
            $this->knownSubjects()
        );

        foreach ($row as $column => $cell) {

            if (
                (int) ($cell['column_span'] ?? 1) !== 1
                || (int) ($cell['row_span'] ?? 1) !== 1
            ) {
                continue;
            }

            $label = $this->normalizeLabel(
                (string) ($cell['text'] ?? '')
            );

            if (
                $label === ''
                || ! in_array($label, $known, true)
            ) {
                continue;
            }

            $map[$column] = $cell;
        }

        /*
        | Si se repite una asignatura, podría tratarse
        | de periodos diferentes o encabezados agrupados.
        | No se interpreta automáticamente esa estructura.
        */

        $labels = [];

        foreach ($map as $cell) {

            $label = $this->normalizeLabel(
                (string) ($cell['text'] ?? '')
            );

            if (isset($labels[$label])) {
                return [];
            }

            $labels[$label] = true;
        }

        return $map;
    }

    /*
    |--------------------------------------------------------------------------
    | Interpretación de estudiantes
    |--------------------------------------------------------------------------
    */

    private function extractStudents(
        array $table,
        array $rows,
        int $minimumConfidence
    ): array {

        $students = [];

        $map = null;

        $academicMap = [];

        $subjectMap = [];

        foreach ($rows as $rowNumber => $row) {

            $possibleMap = $this->headerMap(
                $row,
                $this->studentHeaders()
            );

            if ($this->hasStudentName($possibleMap)) {

                $map = $possibleMap;

                $academicMap = $this->headerMap(
                    $row,
                    $this->academicHeaders()
                );

                $subjectMap = $this->subjectColumnMap(
                    $row
                );

                // La fila de encabezados no es
                // un registro de estudiante.

                continue;
            }

            if ($map === null) {
                continue;
            }

            $fields = [];

            foreach (
                array_keys($this->studentHeaders()) as $field
            ) {

                $column = $map[$field] ?? null;

                $cell = $column !== null
                    ? ($row[$column] ?? [])
                    : [];

                $fields[$field] = $this->candidate(
                    $field,
                    $cell,
                    $minimumConfidence
                );
            }

            $nameParts = [];

            foreach (
                [
                    'nombre_completo',
                    'apellido_paterno',
                    'apellido_materno',
                    'nombres',
                ] as $field
            ) {

                $value = $fields[$field]['raw_value'];

                if ($value !== null && $value !== '') {
                    $nameParts[] = $value;
                }
            }

            if ($nameParts === []) {
                continue;
            }

            $nameText = $this->normalizeLabel(
                implode(' ', $nameParts)
            );

            // Evitar identificar totales o firmas
            // como si fueran nombres de estudiantes.

            if (
                preg_match(
                    '/^(total|subtotal|firma|observaciones|resumen|cantidad)(\s|$)/u',
                    $nameText
                ) === 1
            ) {
                $map = null;
                $academicMap = [];
                $subjectMap = [];

                continue;
            }

            if (
                preg_match('/\p{L}/u', $nameText) !== 1
            ) {
                continue;
            }

            $academicFields = [];

            foreach (
                ['resultado', 'calificacion', 'observacion']
                as $field
            ) {

                $column = $academicMap[$field] ?? null;

                $academicFields[$field] = $this->candidate(
                    $field,
                    $column !== null
                        ? ($row[$column] ?? [])
                        : [],
                    $minimumConfidence
                );
            }

            $subjects = $this->extractStudentSubjects(
                $table,
                $row,
                (int) $rowNumber,
                $academicMap,
                $subjectMap,
                $minimumConfidence
            );

            $students[] = [

                'table_id' => $table['id'] ?? null,

                'page' => (int) ($table['page'] ?? 1),

                'row' => (int) $rowNumber,

                'fields' => $fields,

                'academic_fields' => $academicFields,

                'subjects' => $subjects,

                'status' => 'pendiente_revision',

                'requires_review' => true,

            ];
        }

        return $students;
    }

    /**
     * Comprobar si una fila identifica columnas
     * que pueden contener nombres de estudiantes.
     */
    private function hasStudentName(array $map): bool
    {
        return isset($map['nombre_completo'])
            || isset($map['nombres'])
            || isset($map['apellido_paterno'])
            || isset($map['apellido_materno']);
    }

    /*
    |--------------------------------------------------------------------------
    | Interpretación de asignaturas por estudiante
    |--------------------------------------------------------------------------
    */

    private function extractStudentSubjects(
        array $table,
        array $row,
        int $rowNumber,
        array $academicMap,
        array $subjectMap,
        int $minimumConfidence
    ): array {

        $subjects = [];

        /*
        | Formato vertical:
        |
        | Estudiante | Asignatura | Nota | Resultado
        */

        if (isset($academicMap['asignatura'])) {

            $subject = $this->candidate(
                'asignatura',
                $row[$academicMap['asignatura']] ?? [],
                $minimumConfidence
            );

            if ($subject['value'] !== null) {

                $grade = $this->candidate(
                    'calificacion',
                    isset($academicMap['calificacion'])
                        ? (
                            $row[$academicMap['calificacion']]
                            ?? []
                        )
                        : [],
                    $minimumConfidence
                );

                $result = $this->candidate(
                    'resultado',
                    isset($academicMap['resultado'])
                        ? (
                            $row[$academicMap['resultado']]
                            ?? []
                        )
                        : [],
                    $minimumConfidence
                );

                $observation = $this->candidate(
                    'observacion',
                    isset($academicMap['observacion'])
                        ? (
                            $row[$academicMap['observacion']]
                            ?? []
                        )
                        : [],
                    $minimumConfidence
                );

                $subjects[] = $this->subjectRecord(
                    $table,
                    $subject,
                    $grade,
                    $result,
                    $observation,
                    [
                        'orientation' => 'vertical',
                        'row' => $rowNumber,
                        'column' =>
                            $academicMap['asignatura'],
                    ],
                    $rowNumber
                );
            }

            return $subjects;
        }

        /*
        | Formato horizontal:
        |
        | Estudiante | Matemática | Comunicación
        |
        | Un resultado general del estudiante no se
        | asigna individualmente a cada asignatura.
        */

        foreach ($subjectMap as $column => $header) {

            $cell = $row[$column] ?? [];

            if (
                trim((string) ($cell['text'] ?? '')) === ''
                || (int) ($cell['column_span'] ?? 1) !== 1
                || (int) ($cell['row_span'] ?? 1) !== 1
            ) {
                continue;
            }

            $subject = $this->candidate(
                'asignatura',
                $header,
                $minimumConfidence
            );

            if ($subject['value'] === null) {
                continue;
            }

            $grade = $this->candidate(
                'calificacion',
                $cell,
                $minimumConfidence
            );

            $result = $this->candidate(
                'resultado',
                $cell,
                $minimumConfidence
            );

            if ($result['value'] !== null) {

                $grade = $this->candidate(
                    'calificacion',
                    [],
                    $minimumConfidence
                );

            } else {

                $result = $this->candidate(
                    'resultado',
                    [],
                    $minimumConfidence
                );
            }

            $subjects[] = $this->subjectRecord(
                $table,
                $subject,
                $grade,
                $result,
                $this->candidate(
                    'observacion',
                    [],
                    $minimumConfidence
                ),
                [
                    'orientation' => 'horizontal',
                    'row' => $rowNumber,
                    'column' => (int) $column,
                ],
                $rowNumber
            );
        }

        return $subjects;
    }

    /*
    |--------------------------------------------------------------------------
    | Interpretación de periodos académicos
    |--------------------------------------------------------------------------
    */

    private function extractPeriods(
        array $table,
        array $rows,
        int $minimumConfidence
    ): array {

        /*
        | Formato vertical:
        |
        | Grado | Año académico
        | 1.º   | 1998
        | 2.º   | 1999
        */

        $periods = [];

        $map = null;

        foreach ($rows as $rowNumber => $row) {

            $possibleMap = $this->headerMap(
                $row,
                $this->periodHeaders()
            );

            if (
                isset(
                    $possibleMap['grado'],
                    $possibleMap['anio']
                )
            ) {

                $map = $possibleMap;

                continue;
            }

            if ($map === null) {
                continue;
            }

            $grade = $this->candidate(
                'grado',
                $row[$map['grado']] ?? [],
                $minimumConfidence
            );

            $year = $this->candidate(
                'anio',
                $row[$map['anio']] ?? [],
                $minimumConfidence
            );

            if (
                $grade['value'] === null
                && $year['value'] === null
            ) {
                continue;
            }

            $periods[] = $this->periodRecord(
                $table,
                $grade,
                $year,
                [
                    'orientation' => 'vertical',
                    'row' => (int) $rowNumber,
                ]
            );
        }

        if ($periods !== []) {
            return $periods;
        }

        /*
        | Formato horizontal:
        |
        | Grado          | 1.º  | 2.º  | 3.º
        | Año académico  | 1998 | 1999 | 2000
        */

        return $this->extractHorizontalPeriods(
            $table,
            $rows,
            $minimumConfidence
        );
    }

    private function extractHorizontalPeriods(
        array $table,
        array $rows,
        int $minimumConfidence
    ): array {

        $gradeHeaders = [];
        $yearHeaders = [];

        foreach ($rows as $rowNumber => $row) {

            $map = $this->headerMap(
                $row,
                $this->periodHeaders()
            );

            if (isset($map['grado'])) {

                $gradeHeaders[] = [
                    'row' => $rowNumber,
                    'column' => $map['grado'],
                ];
            }

            if (isset($map['anio'])) {

                $yearHeaders[] = [
                    'row' => $rowNumber,
                    'column' => $map['anio'],
                ];
            }
        }

        // Solo interpretar estructuras inequívocas.

        if (
            count($gradeHeaders) !== 1
            || count($yearHeaders) !== 1
        ) {
            return [];
        }

        $gradeHeader = $gradeHeaders[0];

        $yearHeader = $yearHeaders[0];

        if (
            $gradeHeader['row'] === $yearHeader['row']
            || $gradeHeader['column'] !== $yearHeader['column']
            || abs(
                $gradeHeader['row'] - $yearHeader['row']
            ) > 3
        ) {
            return [];
        }

        $gradeRow = $rows[$gradeHeader['row']];

        $yearRow = $rows[$yearHeader['row']];

        $periods = [];

        foreach ($gradeRow as $column => $cell) {

            if ($column <= $gradeHeader['column']) {
                continue;
            }

            $grade = $this->candidate(
                'grado',
                $cell,
                $minimumConfidence
            );

            $year = $this->candidate(
                'anio',
                $yearRow[$column] ?? [],
                $minimumConfidence
            );

            if (
                $grade['value'] === null
                && $year['value'] === null
            ) {
                continue;
            }

            $periods[] = $this->periodRecord(
                $table,
                $grade,
                $year,
                [
                    'orientation' => 'horizontal',
                    'grade_row' => $gradeHeader['row'],
                    'year_row' => $yearHeader['row'],
                    'column' => (int) $column,
                ]
            );
        }

        return $periods;
    }

    /**
     * Preparar un periodo académico para revisión.
     */
    private function periodRecord(
        array $table,
        array $grade,
        array $year,
        array $position
    ): array {

        return [

            'table_id' => $table['id'] ?? null,

            'page' => (int) ($table['page'] ?? 1),

            'position' => $position,

            'fields' => [
                'grado' => $grade,
                'anio' => $year,
            ],

            'complete' =>
                $grade['value'] !== null
                && $year['value'] !== null,

            'status' => 'pendiente_revision',

            'requires_review' => true,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Interpretación de asignaturas en certificados
    |--------------------------------------------------------------------------
    */

    private function extractCertificateSubjects(
        array $table,
        array $rows,
        array $periods,
        int $minimumConfidence
    ): array {

        $subjects = [];

        $map = null;

        $periodMap = [];

        foreach ($rows as $rowNumber => $row) {

            $possibleMap = $this->headerMap(
                $row,
                array_merge(
                    $this->academicHeaders(),
                    $this->periodHeaders()
                )
            );

            if (
                isset($possibleMap['asignatura'])
                && (
                    isset($possibleMap['calificacion'])
                    || isset($possibleMap['resultado'])
                )
            ) {

                $map = $possibleMap;

                continue;
            }

            if ($map === null) {
                continue;
            }

            $subject = $this->candidate(
                'asignatura',
                $row[$map['asignatura']] ?? [],
                $minimumConfidence
            );

            if ($subject['value'] === null) {
                continue;
            }

            if (
                $this->isFooter(
                    (string) $subject['value']
                )
            ) {
                $map = null;

                continue;
            }

            $grade = $this->candidate(
                'calificacion',
                isset($map['calificacion'])
                    ? ($row[$map['calificacion']] ?? [])
                    : [],
                $minimumConfidence
            );

            $result = $this->candidate(
                'resultado',
                isset($map['resultado'])
                    ? ($row[$map['resultado']] ?? [])
                    : [],
                $minimumConfidence
            );

            if (
                $grade['raw_value'] === null
                && $result['raw_value'] === null
            ) {
                continue;
            }

            $observation = $this->candidate(
                'observacion',
                isset($map['observacion'])
                    ? ($row[$map['observacion']] ?? [])
                    : [],
                $minimumConfidence
            );

            $record = $this->subjectRecord(
                $table,
                $subject,
                $grade,
                $result,
                $observation,
                [
                    'orientation' => 'vertical',
                    'row' => (int) $rowNumber,
                    'column' => $map['asignatura'],
                ]
            );

            $record['period'] = [

                'grado' => $this->candidate(
                    'grado',
                    isset($map['grado'])
                        ? ($row[$map['grado']] ?? [])
                        : [],
                    $minimumConfidence
                ),

                'anio' => $this->candidate(
                    'anio',
                    isset($map['anio'])
                        ? ($row[$map['anio']] ?? [])
                        : [],
                    $minimumConfidence
                ),

            ];

            $subjects[] = $record;
        }

        if ($subjects !== []) {
            return $subjects;
        }

        /*
        | Formato horizontal de certificado:
        |
        | Grado          | 1.º  | 2.º
        | Año académico  | 1998 | 1999
        | Matemática     | 15   | 16
        | Comunicación   | 14   | 17
        */

        foreach ($periods as $period) {

            $position = $period['position'] ?? [];

            if (
                ($position['orientation'] ?? null)
                    !== 'horizontal'
                || ! ($period['complete'] ?? false)
            ) {
                continue;
            }

            $column = (int) (
                $position['column'] ?? 0
            );

            if ($column < 2) {
                continue;
            }

            $periodMap[$column] = $period;
        }

        if ($periodMap === []) {
            return [];
        }

        $firstColumn = min(
            array_keys($periodMap)
        );

        $headerEnd = 0;

        foreach ($periodMap as $period) {

            $position = $period['position'];

            $headerEnd = max(
                $headerEnd,
                (int) $position['grade_row'],
                (int) $position['year_row']
            );
        }

        $known = array_map(
            fn (string $subject): string =>
                $this->normalizeLabel($subject),
            $this->knownSubjects()
        );

        foreach ($rows as $rowNumber => $row) {

            if ($rowNumber <= $headerEnd) {
                continue;
            }

            $possibleSubjects = [];

            foreach ($row as $column => $cell) {

                if ($column >= $firstColumn) {
                    continue;
                }

                $label = $this->normalizeLabel(
                    (string) ($cell['text'] ?? '')
                );

                if (in_array($label, $known, true)) {
                    $possibleSubjects[] = $cell;
                }
            }

            if (count($possibleSubjects) !== 1) {
                continue;
            }

            $subject = $this->candidate(
                'asignatura',
                $possibleSubjects[0],
                $minimumConfidence
            );

            foreach ($periodMap as $column => $period) {

                $cell = $row[$column] ?? [];

                if (
                    trim((string) ($cell['text'] ?? '')) === ''
                    || (int) ($cell['column_span'] ?? 1) !== 1
                    || (int) ($cell['row_span'] ?? 1) !== 1
                ) {
                    continue;
                }

                $grade = $this->candidate(
                    'calificacion',
                    $cell,
                    $minimumConfidence
                );

                $result = $this->candidate(
                    'resultado',
                    $cell,
                    $minimumConfidence
                );

                if ($result['value'] !== null) {

                    $grade = $this->candidate(
                        'calificacion',
                        [],
                        $minimumConfidence
                    );

                } else {

                    $result = $this->candidate(
                        'resultado',
                        [],
                        $minimumConfidence
                    );
                }

                $record = $this->subjectRecord(
                    $table,
                    $subject,
                    $grade,
                    $result,
                    $this->candidate(
                        'observacion',
                        [],
                        $minimumConfidence
                    ),
                    [
                        'orientation' => 'horizontal',
                        'row' => (int) $rowNumber,
                        'column' => (int) $column,
                    ]
                );

                $record['period'] = $period['fields'];

                $subjects[] = $record;
            }
        }

        return $subjects;
    }

    /*
    |--------------------------------------------------------------------------
    | Recuperar información académica desde líneas explícitas
    |--------------------------------------------------------------------------
    */

    private function extractExplicitSubjects(
        array $document,
        int $minimumConfidence
    ): array {

        $subjects = [];

        $definitions = $this->academicHeaders();

        $current = null;

        $currentPage = null;

        $position = 0;

        foreach ($document['lines'] ?? [] as $line) {

            $position++;

            $page = (int) ($line['page'] ?? 1);

            if (
                $current !== null
                && (
                    $page !== $currentPage
                    || $position - $current['position'] > 5
                )
            ) {

                $subjects[] = $this->explicitSubjectRecord(
                    $current,
                    $minimumConfidence
                );

                $current = null;
            }

            $text = trim(
                (string) ($line['text'] ?? '')
            );

            if (
                preg_match(
                    '/^([^:]{1,100}):\s*(.+)$/u',
                    $text,
                    $matches
                ) !== 1
            ) {
                continue;
            }

            $label = $this->normalizeLabel(
                $matches[1]
            );

            $value = trim($matches[2]);

            $field = null;

            foreach ($definitions as $name => $aliases) {

                $normalizedAliases = array_map(
                    fn (string $alias): string =>
                        $this->normalizeLabel($alias),
                    $aliases
                );

                if (
                    in_array(
                        $label,
                        $normalizedAliases,
                        true
                    )
                ) {

                    $field = $name;

                    break;
                }
            }

            if ($field === null) {

                if ($current !== null) {

                    $subjects[] = $this->explicitSubjectRecord(
                        $current,
                        $minimumConfidence
                    );

                    $current = null;
                }

                continue;
            }

            $cell = [

                'id' => $line['id'] ?? null,

                'text' => $value,

                'confidence' =>
                    $line['confidence'] ?? null,

                'row' => null,

                'column' => null,

            ];

            if ($field === 'asignatura') {

                if ($current !== null) {

                    $subjects[] = $this->explicitSubjectRecord(
                        $current,
                        $minimumConfidence
                    );
                }

                $candidate = $this->candidate(
                    'asignatura',
                    $cell,
                    $minimumConfidence
                );

                if ($candidate['value'] === null) {

                    $current = null;

                    continue;
                }

                $current = [

                    'page' => $page,

                    'position' => $position,

                    'fields' => [
                        'asignatura' => $candidate,
                    ],

                ];

                $currentPage = $page;

                continue;
            }

            if ($current === null) {
                continue;
            }

            if (isset($current['fields'][$field])) {

                /*
                | No seleccionar arbitrariamente entre
                | valores repetidos o contradictorios.
                */

                $current['fields'][$field]['value'] = null;

                $current['fields'][$field]['status'] =
                    'valor_ambiguo';

                $current['fields'][$field]['alternatives'][] =
                    $this->candidate(
                        $field,
                        $cell,
                        $minimumConfidence
                    );

                continue;
            }

            $current['fields'][$field] = $this->candidate(
                $field,
                $cell,
                $minimumConfidence
            );
        }

        if ($current !== null) {

            $subjects[] = $this->explicitSubjectRecord(
                $current,
                $minimumConfidence
            );
        }

        return $subjects;
    }

    private function explicitSubjectRecord(
        array $current,
        int $minimumConfidence
    ): array {

        $fields = $current['fields'];

        return $this->subjectRecord(
            [
                'id' => null,
                'page' => $current['page'],
            ],
            $fields['asignatura'],
            $fields['calificacion']
                ?? $this->candidate(
                    'calificacion',
                    [],
                    $minimumConfidence
                ),
            $fields['resultado']
                ?? $this->candidate(
                    'resultado',
                    [],
                    $minimumConfidence
                ),
            $fields['observacion']
                ?? $this->candidate(
                    'observacion',
                    [],
                    $minimumConfidence
                ),
            [
                'orientation' => 'explicit_lines',
                'line_position' => $current['position'],
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar una propuesta de información académica
    |--------------------------------------------------------------------------
    */

    private function subjectRecord(
        array $table,
        array $subject,
        array $grade,
        array $result,
        array $observation,
        array $position,
        ?int $studentRow = null
    ): array {

        return [

            'table_id' => $table['id'] ?? null,

            'page' => (int) ($table['page'] ?? 1),

            'position' => $position,

            'student_reference' => $studentRow !== null
                ? [
                    'table_id' => $table['id'] ?? null,
                    'page' => (int) ($table['page'] ?? 1),
                    'row' => $studentRow,
                ]
                : null,

            'fields' => [

                'asignatura' => $subject,

                'calificacion' => $grade,

                'resultado' => $result,

                'observacion' => $observation,

            ],

            'possible_failed_course' =>
                $result['value'] === 'desaprobado',

            'result_inferred' => false,

            'status' => 'pendiente_revision',

            'requires_review' => true,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Identificar pies de tabla
    |--------------------------------------------------------------------------
    */

    private function isFooter(string $value): bool
    {
        return preg_match(
            '/^(total|subtotal|firma|observaciones|resumen|cantidad|director|secretario)(\s|$)/u',
            $this->normalizeLabel($value)
        ) === 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar campos extraídos
    |--------------------------------------------------------------------------
    */

    private function candidate(
        string $field,
        array $cell,
        int $minimumConfidence
    ): array {

        $raw = trim(
            (string) ($cell['text'] ?? '')
        );

        $confidence = $cell['confidence'] ?? null;

        $confidence = is_numeric($confidence)
            ? round(
                max(0, min(100, (float) $confidence)),
                2
            )
            : null;

        $value = $raw !== ''
            ? $this->normalizeValue($field, $raw)
            : null;

        $status = match (true) {

            $raw === '' => 'no_detectado',

            $value === null => 'valor_invalido',

            $confidence === null => 'sin_confianza',

            $confidence < $minimumConfidence =>
                'baja_confianza',

            default => 'detectado',
        };

        return [

            'value' => $value,

            'raw_value' => $raw !== ''
                ? $raw
                : null,

            'confidence' => $confidence,

            'status' => $status,

            'requires_review' => true,

            'source_id' => $cell['id'] ?? null,

            'row' => $cell['row'] ?? null,

            'column' => $cell['column'] ?? null,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar valores académicos
    |--------------------------------------------------------------------------
    */

    private function normalizeValue(
        string $field,
        string $value
    ): string|int|null {

        $value = trim(
            preg_replace('/\s+/u', ' ', $value) ?? ''
        );

        if ($value === '') {
            return null;
        }

        $label = $this->normalizeLabel($value);

        if (
            $label === ''
            || in_array(
                $label,
                [
                    'no tiene',
                    'no registra',
                    'sin datos',
                    'no aplica',
                    'marcado',
                    'no marcado',
                    'seleccion indeterminada',
                ],
                true
            )
        ) {
            return null;
        }

        if ($field === 'dni') {

            $dni = preg_replace(
                '/\s+/u',
                '',
                $value
            );

            return preg_match(
                '/^[0-9]{8}$/D',
                $dni
            ) === 1
                ? $dni
                : null;
        }

        if ($field === 'codigo_estudiante') {

            if (
                mb_strlen($value) > 30
                || preg_match(
                    '/^[\p{L}\p{N}][\p{L}\p{N}\s.\/-]*$/u',
                    $value
                ) !== 1
            ) {
                return null;
            }

            // Se conserva como texto para no perder
            // los ceros iniciales del identificador.

            return $value;
        }

        if ($field === 'anio') {

            if (
                preg_match(
                    '/^[0-9]{4}$/D',
                    $value
                ) !== 1
            ) {
                return null;
            }

            $year = (int) $value;

            return $year >= 1800
                && $year <= (int) date('Y')
                    ? $year
                    : null;
        }

        if ($field === 'grado') {

            return $this->normalizeGrade($value);
        }

        if ($field === 'asignatura') {

            return $this->normalizeSubject($value);
        }

        if ($field === 'calificacion') {

            return $this->normalizeAcademicGrade(
                $value
            );
        }

        if ($field === 'resultado') {

            return $this->normalizeAcademicResult(
                $value
            );
        }

        if ($field === 'observacion') {

            return mb_strlen($value) <= 1000
                ? $value
                : null;
        }

        /*
        |--------------------------------------------------------------------------
        | Validación básica de nombres y apellidos
        |--------------------------------------------------------------------------
        */

        $limit = match ($field) {

            'apellido_paterno',
            'apellido_materno' => 100,

            'nombres' => 150,

            'nombre_completo' => 350,

            default => 255,
        };

        if (
            mb_strlen($value) > $limit
            || preg_match('/\p{L}/u', $value) !== 1
            || preg_match(
                "/^[\p{L}\p{M}\s.,'’\-]+$/u",
                $value
            ) !== 1
        ) {
            return null;
        }

        // Se conserva el nombre tal como fue reconocido.
        // No se separan automáticamente los apellidos.

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar denominaciones de asignaturas
    |--------------------------------------------------------------------------
    */

    private function normalizeSubject(
        string $value
    ): ?string {

        if (
            mb_strlen($value) > 255
            || preg_match('/\p{L}/u', $value) !== 1
            || $this->isFooter($value)
            || preg_match(
                "/^[\p{L}\p{M}\p{N}\s.,'’()\/&\-]+$/u",
                $value
            ) !== 1
        ) {
            return null;
        }

        $label = $this->normalizeLabel($value);

        foreach ($this->academicHeaders() as $aliases) {

            foreach ($aliases as $alias) {

                if (
                    $label === $this->normalizeLabel($alias)
                ) {
                    return null;
                }
            }
        }

        /*
        | Se conserva la denominación documental.
        | No se sustituye por una asignatura moderna
        | ni por un identificador de base de datos.
        */

        return $value;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar calificaciones
    |--------------------------------------------------------------------------
    */

    private function normalizeAcademicGrade(
        string $value
    ): ?string {

        $value = trim($value);

        /*
        | Calificaciones numéricas.
        |
        | No se presupone una escala vigesimal.
        | Se conserva el valor documental reconocido.
        */

        if (
            preg_match(
                '/^[0-9]{1,3}(?:[.,][0-9]{1,2})?$/D',
                $value
            ) === 1
        ) {

            return str_replace(
                ',',
                '.',
                $value
            );
        }

        /*
        | Calificaciones literales.
        |
        | No se convierten automáticamente a números.
        */

        $literal = mb_strtoupper(
            $value,
            'UTF-8'
        );

        if (
            in_array(
                $literal,
                [
                    'AD',
                    'A',
                    'B',
                    'C',
                    'D',
                    'E',
                    'F',
                ],
                true
            )
        ) {
            return $literal;
        }

        return match (
            $this->normalizeLabel($value)
        ) {

            'excelente' => 'EXCELENTE',

            'muy bueno',
            'muy buena' => 'MUY BUENO',

            'bueno',
            'buena' => 'BUENO',

            'regular' => 'REGULAR',

            'deficiente' => 'DEFICIENTE',

            'suficiente' => 'SUFICIENTE',

            'insuficiente' => 'INSUFICIENTE',

            'logro destacado' => 'LOGRO DESTACADO',

            'logro esperado' => 'LOGRO ESPERADO',

            'en proceso' => 'EN PROCESO',

            'en inicio' => 'EN INICIO',

            default => null,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar resultados académicos explícitos
    |--------------------------------------------------------------------------
    */

    private function normalizeAcademicResult(
        string $value
    ): ?string {

        return match (
            $this->normalizeLabel($value)
        ) {

            'aprobado',
            'aprobada' => 'aprobado',

            'desaprobado',
            'desaprobada',
            'reprobado',
            'reprobada' => 'desaprobado',

            'promovido',
            'promovida' => 'promovido',

            'no promovido',
            'no promovida' => 'no_promovido',

            'retirado',
            'retirada' => 'retirado',

            'trasladado',
            'trasladada' => 'trasladado',

            'ausente' => 'ausente',

            'no se presento',
            'no presentado',
            'no presentada' => 'no_presentado',

            'pendiente' => 'pendiente',

            'requiere recuperacion',
            'recuperacion' => 'recuperacion',

            'requiere subsanacion',
            'subsanacion' => 'subsanacion',

            default => null,
        };
    }

    /**
     * Interpretar un grado como número ordinal.
     *
     * Este valor NO corresponde al ID de la tabla grados.
     */
    private function normalizeGrade(
        string $value
    ): ?int {

        $value = trim($value);

        $value = preg_replace(
            '/\s+grado$/iu',
            '',
            $value
        ) ?? '';

        if (
            preg_match(
                '/^([1-6])(?:\s*(?:[.º°ª]+|ro|do|to|er|mo|o|a))?$/iu',
                $value,
                $matches
            ) === 1
        ) {
            return (int) $matches[1];
        }

        return match (
            $this->normalizeLabel($value)
        ) {

            'primer', 'primero', 'primera' => 1,

            'segundo', 'segunda' => 2,

            'tercer', 'tercero', 'tercera' => 3,

            'cuarto', 'cuarta' => 4,

            'quinto', 'quinta' => 5,

            'sexto', 'sexta' => 6,

            default => null,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar etiquetas documentales
    |--------------------------------------------------------------------------
    */

    private function normalizeLabel(
        string $value
    ): string {

        $value = mb_strtolower(
            trim($value),
            'UTF-8'
        );

        $value = strtr($value, [

            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
            'º' => '',
            '°' => '',

        ]);

        $value = preg_replace(
            '/[^\p{L}\p{N}\s]+/u',
            ' ',
            $value
        ) ?? '';

        $value = preg_replace(
            '/\s+/u',
            ' ',
            $value
        ) ?? '';

        return trim($value);
    }
}