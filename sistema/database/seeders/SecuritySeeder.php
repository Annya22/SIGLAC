<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SecuritySeeder extends Seeder
{
    /**
     * Catálogo de permisos y configuración
     * del rol Administrador de SIGLAC.
     */
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Catálogo de permisos
        |--------------------------------------------------------------------------
        |
        | Cada registro contiene:
        | nombre, slug, módulo y descripción.
        |
        */

        $permisos = [

            // MÓDULO 1 - USUARIOS

            [
                'Ver usuarios',
                'usuarios.ver',
                'Usuarios',
                'Permite consultar usuarios registrados.',
            ],
            [
                'Crear usuarios',
                'usuarios.crear',
                'Usuarios',
                'Permite registrar nuevos usuarios.',
            ],
            [
                'Editar usuarios',
                'usuarios.editar',
                'Usuarios',
                'Permite modificar información de usuarios.',
            ],
            [
                'Cambiar estado de usuarios',
                'usuarios.cambiar_estado',
                'Usuarios',
                'Permite activar o desactivar usuarios.',
            ],
            [
                'Restablecer contraseña',
                'usuarios.restablecer_password',
                'Usuarios',
                'Permite establecer una nueva contraseña a un usuario.',
            ],
            [
                'Asignar roles a usuarios',
                'usuarios.asignar_roles',
                'Usuarios',
                'Permite asignar o modificar el rol de los usuarios.',
            ],

            // MÓDULO 1 - ROLES

            [
                'Ver roles',
                'roles.ver',
                'Roles',
                'Permite consultar los roles registrados.',
            ],
            [
                'Crear roles',
                'roles.crear',
                'Roles',
                'Permite registrar nuevos roles.',
            ],
            [
                'Editar roles',
                'roles.editar',
                'Roles',
                'Permite modificar roles existentes.',
            ],
            [
                'Cambiar estado de roles',
                'roles.cambiar_estado',
                'Roles',
                'Permite activar o desactivar roles.',
            ],
            [
                'Asignar permisos a roles',
                'roles.asignar_permisos',
                'Roles',
                'Permite configurar los permisos correspondientes a un rol.',
            ],

            // MÓDULO 1 - PERMISOS

            [
                'Ver permisos',
                'permisos.ver',
                'Permisos',
                'Permite consultar los permisos disponibles en SIGLAC.',
            ],

            // MÓDULO 2 - INSTITUCIONES EDUCATIVAS

            [
                'Ver instituciones educativas',
                'instituciones.ver',
                'Instituciones educativas',
                'Permite consultar las instituciones educativas registradas.',
            ],
            [
                'Crear instituciones educativas',
                'instituciones.crear',
                'Instituciones educativas',
                'Permite registrar nuevas instituciones educativas.',
            ],
            [
                'Editar instituciones educativas',
                'instituciones.editar',
                'Instituciones educativas',
                'Permite modificar la información de las instituciones educativas.',
            ],
            [
                'Cambiar estado de instituciones educativas',
                'instituciones.cambiar_estado',
                'Instituciones educativas',
                'Permite activar o desactivar instituciones educativas.',
            ],
            [
                'Asignar niveles a instituciones educativas',
                'instituciones.asignar_niveles',
                'Instituciones educativas',
                'Permite asignar o modificar los niveles educativos ofrecidos por una institución.',
            ],

            // MÓDULO 2 - NIVELES

            [
                'Ver niveles',
                'niveles.ver',
                'Niveles',
                'Permite consultar los niveles educativos registrados.',
            ],
            [
                'Crear niveles',
                'niveles.crear',
                'Niveles',
                'Permite registrar nuevos niveles educativos.',
            ],
            [
                'Editar niveles',
                'niveles.editar',
                'Niveles',
                'Permite modificar los niveles educativos registrados.',
            ],
            [
                'Cambiar estado de niveles',
                'niveles.cambiar_estado',
                'Niveles',
                'Permite activar o desactivar niveles educativos.',
            ],

            // MÓDULO 2 - GRADOS

            [
                'Ver grados',
                'grados.ver',
                'Grados',
                'Permite consultar los grados registrados.',
            ],
            [
                'Crear grados',
                'grados.crear',
                'Grados',
                'Permite registrar nuevos grados educativos.',
            ],
            [
                'Editar grados',
                'grados.editar',
                'Grados',
                'Permite modificar los grados registrados.',
            ],
            [
                'Cambiar estado de grados',
                'grados.cambiar_estado',
                'Grados',
                'Permite activar o desactivar grados.',
            ],

            // MÓDULO 2 - ESTUDIANTES

            [
                'Ver estudiantes',
                'estudiantes.ver',
                'Estudiantes',
                'Permite consultar los estudiantes registrados.',
            ],
            [
                'Crear estudiantes',
                'estudiantes.crear',
                'Estudiantes',
                'Permite registrar nuevos estudiantes.',
            ],
            [
                'Editar estudiantes',
                'estudiantes.editar',
                'Estudiantes',
                'Permite modificar la información de los estudiantes.',
            ],
            [
                'Cambiar estado de estudiantes',
                'estudiantes.cambiar_estado',
                'Estudiantes',
                'Permite activar o desactivar estudiantes.',
            ],

            // MÓDULO 3 - TIPOS DE ACTA

            [
                'Ver tipos de acta',
                'tipos_acta.ver',
                'Tipos de acta',
                'Permite consultar los tipos de acta registrados.',
            ],
            [
                'Crear tipos de acta',
                'tipos_acta.crear',
                'Tipos de acta',
                'Permite registrar nuevos tipos de acta.',
            ],
            [
                'Editar tipos de acta',
                'tipos_acta.editar',
                'Tipos de acta',
                'Permite modificar los tipos de acta registrados.',
            ],
            [
                'Cambiar estado de tipos de acta',
                'tipos_acta.cambiar_estado',
                'Tipos de acta',
                'Permite activar o desactivar tipos de acta.',
            ],

            // MÓDULO 3 - UBICACIONES

            [
                'Ver ubicaciones',
                'ubicaciones.ver',
                'Ubicaciones',
                'Permite consultar las ubicaciones físicas registradas.',
            ],
            [
                'Crear ubicaciones',
                'ubicaciones.crear',
                'Ubicaciones',
                'Permite registrar nuevas ubicaciones físicas documentales.',
            ],
            [
                'Editar ubicaciones',
                'ubicaciones.editar',
                'Ubicaciones',
                'Permite modificar las ubicaciones físicas registradas.',
            ],
            [
                'Cambiar estado de ubicaciones',
                'ubicaciones.cambiar_estado',
                'Ubicaciones',
                'Permite activar o desactivar ubicaciones físicas.',
            ],

            // MÓDULO 3 - ACTAS

            [
                'Ver actas',
                'actas.ver',
                'Actas',
                'Permite consultar las actas históricas registradas.',
            ],
            [
                'Crear actas',
                'actas.crear',
                'Actas',
                'Permite registrar nuevas actas históricas.',
            ],
            [
                'Editar actas',
                'actas.editar',
                'Actas',
                'Permite modificar la información de las actas registradas.',
            ],
            [
                'Cambiar estado de actas',
                'actas.cambiar_estado',
                'Actas',
                'Permite activar o desactivar actas registradas.',
            ],
            [
                'Asignar estudiantes a actas',
                'actas.asignar_estudiantes',
                'Actas',
                'Permite relacionar o modificar los estudiantes asociados a un acta.',
            ],

            // MÓDULO 4 - ASIGNATURAS

            [
                'Ver asignaturas',
                'asignaturas.ver',
                'Asignaturas',
                'Permite consultar las asignaturas registradas.',
            ],
            [
                'Crear asignaturas',
                'asignaturas.crear',
                'Asignaturas',
                'Permite registrar nuevas asignaturas.',
            ],
            [
                'Editar asignaturas',
                'asignaturas.editar',
                'Asignaturas',
                'Permite modificar las asignaturas registradas.',
            ],
            [
                'Cambiar estado de asignaturas',
                'asignaturas.cambiar_estado',
                'Asignaturas',
                'Permite activar o desactivar asignaturas.',
            ],

            // MÓDULO 4 - CURSOS DESAPROBADOS

            [
                'Ver cursos desaprobados',
                'cursos_desaprobados.ver',
                'Cursos desaprobados',
                'Permite consultar los cursos desaprobados registrados para los estudiantes.',
            ],
            [
                'Crear cursos desaprobados',
                'cursos_desaprobados.crear',
                'Cursos desaprobados',
                'Permite registrar cursos desaprobados asociados a estudiantes y actas históricas.',
            ],
            [
                'Editar cursos desaprobados',
                'cursos_desaprobados.editar',
                'Cursos desaprobados',
                'Permite modificar la información de los cursos desaprobados registrados.',
            ],
            [
                'Cambiar estado de cursos desaprobados',
                'cursos_desaprobados.cambiar_estado',
                'Cursos desaprobados',
                'Permite activar o desactivar cursos desaprobados registrados.',
            ],

            // MÓDULO 4 - SUBSANACIONES

            [
                'Ver subsanaciones',
                'subsanaciones.ver',
                'Subsanaciones',
                'Permite consultar las subsanaciones registradas.',
            ],
            [
                'Crear subsanaciones',
                'subsanaciones.crear',
                'Subsanaciones',
                'Permite registrar nuevas subsanaciones de cursos desaprobados.',
            ],
            [
                'Editar subsanaciones',
                'subsanaciones.editar',
                'Subsanaciones',
                'Permite modificar la información de las subsanaciones registradas.',
            ],
            [
                'Cambiar estado de subsanaciones',
                'subsanaciones.cambiar_estado',
                'Subsanaciones',
                'Permite activar o desactivar subsanaciones registradas.',
            ],

            // MÓDULO 5 - DIGITALIZACIÓN DOCUMENTAL

            [
                'Ver digitalizaciones',
                'digitalizaciones.ver',
                'Digitalización documental',
                'Permite consultar el repositorio de documentos digitalizados.',
            ],
            [
                'Crear digitalizaciones',
                'digitalizaciones.crear',
                'Digitalización documental',
                'Permite cargar documentos históricos en formato PDF, JPG o PNG.',
            ],
            [
                'Procesar OCR',
                'digitalizaciones.procesar_ocr',
                'Digitalización documental',
                'Permite iniciar o repetir el procesamiento OCR de documentos digitalizados.',
            ],
            [
                'Revisar digitalizaciones',
                'digitalizaciones.revisar',
                'Digitalización documental',
                'Permite revisar, corregir y validar los datos obtenidos mediante OCR.',
            ],
            [
                'Descargar digitalizaciones',
                'digitalizaciones.descargar',
                'Digitalización documental',
                'Permite visualizar o descargar los archivos digitalizados almacenados.',
            ],
            [
                'Cambiar estado de digitalizaciones',
                'digitalizaciones.cambiar_estado',
                'Digitalización documental',
                'Permite activar o desactivar documentos digitalizados.',
            ],

            /*
            |--------------------------------------------------------------------------
            | MÓDULO 5 - CERTIFICADOS HISTÓRICOS
            |--------------------------------------------------------------------------
            */

            [
                'Ver certificados históricos',
                'certificados.ver',
                'Certificados históricos',
                'Permite consultar y localizar los certificados históricos registrados.',
            ],
            [
                'Crear certificados históricos',
                'certificados.crear',
                'Certificados históricos',
                'Permite registrar certificados históricos, sus periodos académicos y documentos relacionados.',
            ],
            [
                'Editar certificados históricos',
                'certificados.editar',
                'Certificados históricos',
                'Permite modificar los datos, periodos académicos, ubicaciones y relaciones de los certificados registrados.',
            ],
            [
                'Cambiar estado de certificados históricos',
                'certificados.cambiar_estado',
                'Certificados históricos',
                'Permite activar o desactivar certificados históricos sin eliminar su información.',
            ],

            // MÓDULO 6 - BÚSQUEDA Y LOCALIZACIÓN

            [
                'Ver búsqueda y localización',
                'busquedas.ver',
                'Búsqueda y localización',
                'Permite buscar documentos históricos y consultar su ubicación física.',
            ],

            // MÓDULO 7 - GESTIÓN DE SOLICITUDES

            [
                'Ver solicitudes',
                'solicitudes.ver',
                'Gestión de solicitudes',
                'Permite consultar las solicitudes registradas y su seguimiento.',
            ],
            [
                'Crear solicitudes',
                'solicitudes.crear',
                'Gestión de solicitudes',
                'Permite registrar nuevas solicitudes de búsqueda documental.',
            ],
            [
                'Editar solicitudes',
                'solicitudes.editar',
                'Gestión de solicitudes',
                'Permite modificar los datos de las solicitudes registradas.',
            ],
            [
                'Cambiar estado de solicitudes',
                'solicitudes.cambiar_estado',
                'Gestión de solicitudes',
                'Permite actualizar el estado de atención de una solicitud.',
            ],
            [
                'Vincular documentos a solicitudes',
                'solicitudes.vincular_documentos',
                'Gestión de solicitudes',
                'Permite relacionar actas y subsanaciones localizadas con una solicitud.',
            ],
            [
                'Registrar observaciones de solicitudes',
                'solicitudes.registrar_observacion',
                'Gestión de solicitudes',
                'Permite registrar observaciones e incidencias durante la atención de una solicitud.',
            ],

            // MÓDULO 8 - REPORTES Y ESTADÍSTICAS

            [
                'Ver reportes y estadísticas',
                'reportes.ver',
                'Reportes y estadísticas',
                'Permite consultar indicadores, estadísticas y reportes de gestión documental, académica y atención de solicitudes.',
            ],
            [
                'Exportar reportes',
                'reportes.exportar',
                'Reportes y estadísticas',
                'Permite exportar los resultados de los reportes autorizados, considerando los filtros aplicados.',
            ],
        ];

        DB::transaction(function () use ($permisos) {

            /*
            |--------------------------------------------------------------------------
            | Registrar o actualizar permisos
            |--------------------------------------------------------------------------
            */

            foreach ($permisos as $permiso) {

                [$nombre, $slug, $modulo, $descripcion] = $permiso;

                $registro = Permission::firstOrNew([
                    'slug' => $slug,
                ]);

                $registro->nombre = $nombre;
                $registro->modulo = $modulo;
                $registro->descripcion = $descripcion;

                // Los permisos nuevos se crean activos.
                // Los existentes conservan su estado.

                if (! $registro->exists) {
                    $registro->activo = true;
                }

                $registro->save();
            }

            /*
            |--------------------------------------------------------------------------
            | Rol Administrador
            |--------------------------------------------------------------------------
            */

            $administrador = Role::updateOrCreate(
                [
                    'slug' => 'administrador',
                ],
                [
                    'nombre' => 'Administrador',
                    'descripcion' => 'Rol con acceso administrativo completo al sistema.',
                    'activo' => true,
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Asignar todos los permisos activos al Administrador
            |--------------------------------------------------------------------------
            */

            $administrador->permissions()->sync(
                Permission::where('activo', true)->pluck('id')
            );
        });
    }
}