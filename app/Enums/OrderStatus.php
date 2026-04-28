<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment   = 'pending_payment';
    case Paid             = 'paid';
    case Preparing        = 'preparing';
    case ReadyForPickup   = 'ready_for_pickup';
    case PickedUp         = 'picked_up';
    case Cancelled        = 'cancelled';
    case Refunded         = 'refunded';
    case PaymentFailed    = 'payment_failed';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pendiente de pago',
            self::Paid           => 'Pagado',
            self::Preparing      => 'Preparando',
            self::ReadyForPickup => 'Listo para recoger',
            self::PickedUp       => 'Entregado',
            self::Cancelled      => 'Cancelado',
            self::Refunded       => 'Devuelto',
            self::PaymentFailed  => 'Pago fallido',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::PendingPayment => 'chip chip--warn',
            self::Paid           => 'chip chip--info',
            self::Preparing      => 'chip chip--info',
            self::ReadyForPickup => 'chip chip--published',
            self::PickedUp       => 'chip chip--neutral',
            self::Cancelled      => 'chip chip--deleted',
            self::Refunded       => 'chip chip--deleted',
            self::PaymentFailed  => 'chip chip--danger',
        };
    }

    /**
     * Transiciones permitidas desde el admin. Stripe webhook tiene su propio
     * flujo (pending_payment → paid / payment_failed) que no pasa por aquí.
     *
     * @return list<self>
     */
    public function allowedTransitionsFromAdmin(): array
    {
        return match ($this) {
            self::Paid             => [self::Preparing, self::Cancelled],
            self::Preparing        => [self::ReadyForPickup, self::Cancelled],
            self::ReadyForPickup   => [self::PickedUp, self::Cancelled],
            self::Cancelled        => [self::Refunded],
            // No transiciones desde estos estados
            self::PendingPayment, self::PickedUp, self::Refunded, self::PaymentFailed => [],
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Estados que el admin debe atender (mostrar en card "sin atender"). */
    public static function unattendedStatuses(): array
    {
        return [self::Paid, self::Preparing];
    }

    /**
     * Estados "activos" en el listado: pedidos vivos que el operador trabaja
     * hoy. Default filter del listado de pedidos en admin.
     */
    public static function activeStatuses(): array
    {
        return [self::Paid, self::Preparing, self::ReadyForPickup];
    }
}
