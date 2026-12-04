<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition()
    {
        $statuses = ['En attente', 'En livraison', 'Livré', 'Retour'];
        $payments = ['Payé', 'Non payé'];
        $senders = ['Ama', 'Extra', 'FastShip', 'Logistics Pro'];
        $cities = ['Tunis', 'Ariana', 'Sfax', 'Sousse', 'Béja', 'Manouba', 'Bizerte', 'Ben Arous'];

        return [
            'client_name' => $this->faker->firstName() . ' ' . $this->faker->lastName(),
            'phone' => $this->faker->phoneNumber(),
            'city' => $this->faker->randomElement($cities),
            'address' => $this->faker->address(),
            'payment_status' => $this->faker->randomElement($payments),
            'total' => $this->faker->randomFloat(2, 15, 220),
            'order_status' => $this->faker->randomElement($statuses),
            'sender' => $this->faker->randomElement($senders),
            'is_exchange' => $this->faker->boolean(10),
            'quantity' => $this->faker->numberBetween(1, 6),
            'package_count' => $this->faker->numberBetween(1, 3),
            'items_count' => $this->faker->numberBetween(1, 4),
            'content' => $this->faker->sentence(5),
            'notes' => $this->faker->optional()->sentence(8),
            'private_note' => $this->faker->optional()->sentence(6),
            'external_barcode' => $this->faker->optional()->ean13(),
            'allow_open' => $this->faker->boolean(85),
            'fragile' => $this->faker->boolean(15),
            'created_at' => $this->faker->dateTimeBetween('-14 days', 'now'),
            'updated_at' => now(),
        ];
    }
}
