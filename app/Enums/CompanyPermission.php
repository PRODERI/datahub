<?php

namespace App\Enums;

/**
 * Catálogo cerrado de permisos que un admin de empresa puede otorgar a un
 * rol personalizado. Cada caso reemplaza un chequeo que hoy está
 * hardcodeado a "rol admin" en alguna Policy o componente — no se inventan
 * restricciones nuevas sobre acciones que hoy son libres (ej: resolver
 * conflictos de fusión sigue abierto a cualquier comercial).
 */
enum CompanyPermission: string
{
    case DeleteProfiles = 'perfiles.eliminar';
    case ManageCatalogs = 'catalogos.gestionar';
    case ManageUsers = 'usuarios.gestionar';
    case ManageSettings = 'configuracion.gestionar';
    case ManageRoles = 'roles.gestionar';
    case ResolveMergeCandidates = 'conflictos.resolver';
    case ManageEmailCampaigns = 'email_campanas.gestionar';

    public function label(): string
    {
        return match ($this) {
            self::DeleteProfiles => 'Eliminar perfiles',
            self::ManageCatalogs => 'Gestionar catálogos y productos',
            self::ManageUsers => 'Gestionar usuarios de la empresa',
            self::ManageSettings => 'Gestionar configuración de la empresa',
            self::ManageRoles => 'Gestionar roles y permisos',
            self::ResolveMergeCandidates => 'Fusionar o descartar conflictos de perfiles duplicados',
            self::ManageEmailCampaigns => 'Gestionar plantillas y campañas de email',
        };
    }
}
