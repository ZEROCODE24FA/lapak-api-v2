<?php

use App\Domain\Audit\RantaiHash;

it('memulai rantai dari enam puluh empat nol', function () {
    expect(RantaiHash::awal())->toBe(str_repeat('0', 64));
});

it('menghasilkan hash yang sama untuk isi yang sama', function () {
    $isi = ['peristiwa' => 'dana.dilepas', 'sasaran' => 'pesanan:LPK-1'];

    expect(RantaiHash::hitung(RantaiHash::awal(), $isi))
        ->toBe(RantaiHash::hitung(RantaiHash::awal(), $isi))
        ->toHaveLength(64);
});

it('tidak terpengaruh urutan kunci, di tingkat mana pun', function () {
    $a = ['b' => 1, 'a' => ['y' => 2, 'x' => 3]];
    $b = ['a' => ['x' => 3, 'y' => 2], 'b' => 1];

    expect(RantaiHash::kanonik($a))->toBe(RantaiHash::kanonik($b))
        ->and(RantaiHash::hitung(RantaiHash::awal(), $a))
        ->toBe(RantaiHash::hitung(RantaiHash::awal(), $b));
});

it('mempertahankan urutan elemen pada larik berurutan', function () {
    expect(RantaiHash::kanonik(['x' => [3, 1, 2]]))->toBe('{"x":[3,1,2]}');
});

it('berubah bila satu huruf pada isi berubah', function () {
    expect(RantaiHash::hitung(RantaiHash::awal(), ['sasaran' => 'toko:4']))
        ->not->toBe(RantaiHash::hitung(RantaiHash::awal(), ['sasaran' => 'toko:5']));
});

it('berubah bila hash sebelumnya berubah', function () {
    $isi = ['sasaran' => 'toko:4'];

    expect(RantaiHash::hitung(RantaiHash::awal(), $isi))
        ->not->toBe(RantaiHash::hitung(str_repeat('1', 64), $isi));
});

it('menolak bilangan pecahan, di tingkat mana pun', function () {
    expect(fn () => RantaiHash::kanonik(['jumlah' => 0.1]))
        ->toThrow(InvalidArgumentException::class, 'pecahan');

    expect(fn () => RantaiHash::kanonik(['a' => ['b' => 1.5]]))
        ->toThrow(InvalidArgumentException::class, 'pecahan');
});

it('menolak objek', function () {
    expect(fn () => RantaiHash::kanonik(['a' => new stdClass]))
        ->toThrow(InvalidArgumentException::class, 'skalar atau larik');
});

it('tidak meloloskan karakter Unicode dan garis miring', function () {
    expect(RantaiHash::kanonik(['c' => 'lunas — ok', 'p' => 'a/b']))
        ->toBe('{"c":"lunas — ok","p":"a/b"}');
});
