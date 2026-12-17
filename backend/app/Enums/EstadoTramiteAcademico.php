<?php

namespace App\Enums;

enum EstadoTramiteAcademico: string
{
    case Solicitado = 'solicitado';
    case PendientePago = 'pendiente_pago';
    case EnRevision = 'en_revision';
    case Observado = 'observado';
    case CargadoEnPlataforma = 'cargado_en_plataforma';
    case Aprobado = 'aprobado';
    case ListoParaRetirar = 'listo_para_retirar';
    case Entregado = 'entregado';
    case Rechazado = 'rechazado';

    public function label(): string
    {
        return match ($this) {
            self::Solicitado => 'Solicitado',
            self::PendientePago => 'Pendiente de Pago',
            self::EnRevision => 'En Revisión',
            self::Observado => 'Observado',
            self::CargadoEnPlataforma => 'Cargado en Plataforma',
            self::Aprobado => 'Aprobado',
            self::ListoParaRetirar => 'Listo para Retirar',
            self::Entregado => 'Entregado',
            self::Rechazado => 'Rechazado',
        };
    }
}
