<?php

namespace App\Domain\School\Actions;

use App\Http\Requests\StoreSchoolRequest;
use App\Models\School;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CreateSchoolAction
{
    public function execute(StoreSchoolRequest $request): School
    {
        $data = $request->validated();

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')
                ->store('schools/logos', 'public');
        }

        return School::create($data);
    }
}
