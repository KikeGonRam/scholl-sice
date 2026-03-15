<?php

namespace App\Domain\Academic\Actions;

use App\Http\Requests\UpdateGradingConfigRequest;
use App\Models\GradeRubric;
use App\Models\GradingConfig;
use Illuminate\Support\Facades\DB;

class UpdateGradingConfigAction
{
    public function execute(
        UpdateGradingConfigRequest $request,
        GradingConfig $config
    ): GradingConfig {
        DB::transaction(function () use ($request, $config) {
            $data = $request->validated();
            $rubrics = $data['rubrics'] ?? null;
            unset($data['rubrics']);

            $config->update($data);

            // Sincronizar rubros si se enviaron
            if ($rubrics !== null) {
                // Validar que los pesos sumen 100
                $totalWeight = collect($rubrics)->sum('weight');
                if (abs($totalWeight - 100) > 0.01) {
                    throw new \InvalidArgumentException(
                        'Los pesos de los rubros deben sumar exactamente 100%.'
                    );
                }

                // Desactivar todos los rubros actuales
                GradeRubric::where('school_id', $config->school_id)
                    ->update(['active' => false]);

                // Crear o actualizar los nuevos
                foreach ($rubrics as $idx => $rubric) {
                    GradeRubric::updateOrCreate(
                        [
                            'school_id' => $config->school_id,
                            'name'      => $rubric['name'],
                        ],
                        [
                            'weight'     => $rubric['weight'],
                            'sort_order' => $rubric['sort_order']
                                ?? $idx + 1,
                            'active'     => true,
                        ]
                    );
                }
            }
        });

        return $config->fresh();
    }
}
