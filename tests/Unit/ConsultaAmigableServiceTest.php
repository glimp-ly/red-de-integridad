<?php

use App\Services\Proyectos\ConsultaAmigableService;

test('sanitizeAmount normaliza formatos numéricos peruanos y europeos', function () {
    expect(ConsultaAmigableService::sanitizeAmount(null))->toBeNull();
    expect(ConsultaAmigableService::sanitizeAmount(''))->toBeNull();
    expect(ConsultaAmigableService::sanitizeAmount('-'))->toBeNull();
    expect(ConsultaAmigableService::sanitizeAmount('1,734,973,811'))->toBe(1734973811.0);
    expect(ConsultaAmigableService::sanitizeAmount('1,234.56'))->toBe(1234.56);
    expect(ConsultaAmigableService::sanitizeAmount('1.433.843,50'))->toBe(1433843.5);
    expect(ConsultaAmigableService::sanitizeAmount('&nbsp; 56,7 %'))->toBe(56.7);
    expect(ConsultaAmigableService::sanitizeAmount("\u{00a0}45.8"))->toBe(45.8);
    expect(ConsultaAmigableService::sanitizeAmount(302809))->toBe(302809.0);
});
