<?php

namespace App\Console\Commands;

use App\Models\GroupOffer;
use App\Services\GroupOfferService;
use Illuminate\Console\Command;
use Throwable;

class CloseOffers extends Command
{
    // NOMBRE DEL COMANDO
    protected $signature = 'colmena:close-offers
                            {--dry-run : Consultar sin modificar ofertas}';

    // DESCRIPCION DEL COMANDO
    protected $description = 'Cerrar ofertas grupales vencidas o agotadas';

    // EJECUTAR COMANDO
    public function handle(GroupOfferService $groupOfferService): int
    {
        $reviewed = 0;
        $completed = 0;
        $expired = 0;
        $errors = 0;

        $dryRun = $this->option('dry-run');

        $this->info('Revisando ofertas grupales...');

        // CONSULTAR OFERTAS ACTIVAS
        GroupOffer::query()
            ->whereIn('status', [
                'published',
                'goal_reached',
            ])
            ->chunkById(100, function ($offers) use (
                $groupOfferService,
                $dryRun,
                &$reviewed,
                &$completed,
                &$expired,
                &$errors
            ) {

                foreach ($offers as $offer) {

                    $reviewed++;

                    try {

                        // VALIDAR CONDICIONES DE CIERRE
                        if (!$offer->hasEnded() && !$offer->isSoldOut()) {
                            continue;
                        }

                        // MODO DE PRUEBA
                        if ($dryRun) {
                            $this->info(
                                "Oferta #{$offer->id} lista para cerrar."
                            );

                            continue;
                        }

                        // CERRAR OFERTA
                        $result = $groupOfferService->close($offer);

                        if ($result->status === 'completed') {

                            $completed++;

                            $this->info(
                                "Oferta #{$result->id} completada."
                            );

                        } elseif ($result->status === 'expired') {

                            $expired++;

                            $this->warn(
                                "Oferta #{$result->id} expirada."
                            );
                        }

                    } catch (Throwable $exception) {

                        $errors++;

                        report($exception);

                        $this->error(
                            "Error al cerrar oferta #{$offer->id}: "
                            . $exception->getMessage()
                        );
                    }
                }
            });

        // MOSTRAR RESULTADOS
        $this->newLine();

        $this->table(
            ['Concepto', 'Cantidad'],
            [
                ['Ofertas revisadas', $reviewed],
                ['Ofertas completadas', $completed],
                ['Ofertas expiradas', $expired],
                ['Errores', $errors],
            ]
        );

        return $errors > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}