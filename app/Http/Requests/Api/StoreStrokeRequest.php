<?php

namespace App\Http\Requests\Api;

class StoreStrokeRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'color' => ['required', 'string', 'regex:/^(?:(?:LINE|RECT|CIRC):)?#[0-9A-Fa-f]{6}$/'],
            'size' => ['required', 'integer', 'min:1', 'max:80'],
            'points' => ['required'],
            'seq' => ['nullable', 'integer', 'min:0'],
            'is_start' => ['nullable'],
            'op_id' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $points = $this->decodedPoints();
                if ($points === null || count($points) === 0 || count($points) > 2000) {
                    $validator->errors()->add('points', 'Points must be a valid array of 1 to 2000 coordinates.');

                    return;
                }

                $color = (string) $this->input('color', '');
                if (preg_match('/^(LINE|RECT|CIRC):/', $color) === 1 && count($points) !== 2) {
                    $validator->errors()->add('points', 'Geometric shapes require exactly 2 endpoint coordinates.');

                    return;
                }

                foreach ($points as $point) {
                    if (
                        ! is_array($point)
                        || ! isset($point['x'], $point['y'])
                        || ! is_numeric($point['x'])
                        || ! is_numeric($point['y'])
                    ) {
                        $validator->errors()->add('points', 'Each point must contain numeric x and y coordinates.');

                        return;
                    }
                }
            },
        ];
    }

    /**
     * @return array<int, array{x: float, y: float}>
     */
    public function normalizedPoints(): array
    {
        $points = $this->decodedPoints() ?? [];

        return array_map(static fn (array $pt): array => [
            'x' => round(max(0.0, min(1.0, (float) $pt['x'])), 4),
            'y' => round(max(0.0, min(1.0, (float) $pt['y'])), 4),
        ], $points);
    }

    /**
     * @return array<int, mixed>|null
     */
    private function decodedPoints(): ?array
    {
        $raw = $this->input('points');
        if (is_array($raw)) {
            return array_values($raw);
        }

        if (! is_string($raw)) {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_values($decoded) : null;
    }
}
