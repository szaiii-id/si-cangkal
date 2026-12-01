<?php

use App\Enums\RefundReason;
use App\Http\Requests\Client\StoreClientRefundRequest;
use Illuminate\Support\Facades\Validator;

test('it_validates_reason_and_catatan', function () {
    $validate = function (array $data) {
        $request = new StoreClientRefundRequest;
        $request->merge($data);

        // prepareForValidation() normalnya dijalankan pipeline HTTP; panggil
        // manual supaya aturan min:10 diukur setelah catatan di-trim.
        (fn () => $this->prepareForValidation())->call($request);

        return Validator::make($request->all(), $request->rules(), $request->messages());
    };

    $tanpaCatatan = $validate([
        'reason' => 'OTHERS',
        'catatan' => '',
    ]);
    expect($tanpaCatatan->fails())->toBeTrue()
        ->and($tanpaCatatan->errors()->has('catatan'))->toBeTrue();

    $valid = $validate([
        'reason' => 'REQUESTED_BY_CUSTOMER',
        'catatan' => str_repeat('a', 10),
    ]);
    expect($valid->fails())->toBeFalse();

    $alasanTidakDidukung = $validate([
        'reason' => 'CANCELLATION',
        'catatan' => str_repeat('a', 10),
    ]);
    expect($alasanTidakDidukung->fails())->toBeTrue()
        ->and($alasanTidakDidukung->errors()->has('reason'))->toBeTrue();
});

test('it_returns_typed_refund_data', function () {
    $request = new StoreClientRefundRequest;
    $request->merge([
        'reason' => 'REQUESTED_BY_CUSTOMER',
        'catatan' => '   Tidak jadi berangkat   ',
    ]);
    (fn () => $this->prepareForValidation())->call($request);

    $validator = Validator::make($request->all(), $request->rules(), $request->messages());
    $validator->validate();
    $request->setValidator($validator);

    $data = $request->refundData();

    expect($data['reason'])->toBe(RefundReason::REQUESTED_BY_CUSTOMER)
        ->and($data['catatan'])->toBe('Tidak jadi berangkat');
});
