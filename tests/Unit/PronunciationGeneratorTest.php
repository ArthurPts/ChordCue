<?php

use App\Jobs\GenerateChordAudio;
use App\Services\PronunciationGenerator;

describe('PronunciationGenerator — Tabel Output Bawaan (§8)', function () {
    test('menghasilkan pelafalan bahasa Indonesia sesuai tabel ekspektasi', function (string $namaChord, string $hasilHarapan) {
        $pembuatPelafalan = new PronunciationGenerator();

        expect($pembuatPelafalan->generate($namaChord))->toBe($hasilHarapan);
    })->with([
        'C'        => ['C', 'C'],
        'A'        => ['A', 'A'],
        'Am'       => ['Am', 'A minor'],
        'C#'       => ['C#', 'Cis'],
        'Bb'       => ['Bb', 'Bes'],
        'Eb'       => ['Eb', 'E es'],
        'Ab'       => ['Ab', 'A es'],
        'A#'       => ['A#', 'A is'],
        'E#'       => ['E#', 'E is'],
        'Gb'       => ['Gb', 'Ges'],
        'Abm'      => ['Abm', 'A es minor'],
        'F#m7'     => ['F#m7', 'Fis minor tujuh'],
        'Cmaj7'    => ['Cmaj7', 'C mayor tujuh'],
        'Dsus4'    => ['Dsus4', 'D sus empat'],
        'Cadd9'    => ['Cadd9', 'C add sembilan'],
        'F#m7b5'   => ['F#m7b5', 'Fis minor tujuh mol lima'],
        'C7#9'     => ['C7#9', 'C tujuh kres sembilan'],
        'Cmaj7#11' => ['Cmaj7#11', 'C mayor tujuh kres sebelas'],
        'C#/D'     => ['C#/D', 'Cis on D'],
        'G/Bb'     => ['G/Bb', 'G on Bes'],
        'Bb/D'     => ['Bb/D', 'Bes on D'],
        'C6/9'     => ['C6/9', 'C enam sembilan'],
        'C69'      => ['C69', 'C enam sembilan'],
        'C7-5'     => ['C7-5', 'C tujuh mol lima'],
        'Cm7-5'    => ['Cm7-5', 'C minor tujuh mol lima'],
        'C-7'      => ['C-7', 'C minor tujuh'],
    ]);

    test('mendukung aksidental langka (E#, B#, Cb, Fb) dan simbol unicode', function () {
        $pembuatPelafalan = new PronunciationGenerator();

        expect($pembuatPelafalan->generate('E#'))->toBe('E is');
        expect($pembuatPelafalan->generate('A#'))->toBe('A is');
        expect($pembuatPelafalan->generate('B#'))->toBe('Bis');
        expect($pembuatPelafalan->generate('Cb'))->toBe('Ces');
        expect($pembuatPelafalan->generate('Fb'))->toBe('Fes');
        expect($pembuatPelafalan->generate('F♯m7'))->toBe('Fis minor tujuh');
        expect($pembuatPelafalan->generate('B♭/D'))->toBe('Bes on D');
        expect($pembuatPelafalan->generate('Cø7'))->toBe('C half dim tujuh');
        expect($pembuatPelafalan->generate('Chalf-dim'))->toBe('C half dim');
        expect($pembuatPelafalan->generate('D+7'))->toBe('D aug tujuh');
        expect($pembuatPelafalan->generate('E7alt'))->toBe('E tujuh alt');
        expect($pembuatPelafalan->generate('Ddim7'))->toBe('D dim tujuh');
        expect($pembuatPelafalan->generate('C7sus4'))->toBe('C tujuh sus empat');
        expect($pembuatPelafalan->generate('C7(-5)'))->toBe('C tujuh mol lima');
        expect($pembuatPelafalan->generate('Am(maj7)'))->toBe('A minor mayor tujuh');
        expect($pembuatPelafalan->generate('C7b13'))->toBe('C tujuh mol tiga belas');
        expect($pembuatPelafalan->generate('Comit3'))->toBe('C omit tiga');
    });
});

describe('PronunciationGenerator — Pengaturan Konfigurasi', function () {
    test('mengikuti switch spaced_accidental_notes dan use_irregular_flats', function () {
        $pembuatSpasiBawaan = new PronunciationGenerator();
        $pembuatTradisional = new PronunciationGenerator(['use_irregular_flats' => true]);
        $pembuatGabungReguler = new PronunciationGenerator([
            'use_irregular_flats'     => false,
            'spaced_accidental_notes' => [],
        ]);

        // Bawaan: A dan E memakai spasi untuk is dan es
        expect($pembuatSpasiBawaan->generate('Eb'))->toBe('E es');
        expect($pembuatSpasiBawaan->generate('Ab'))->toBe('A es');
        expect($pembuatSpasiBawaan->generate('E#'))->toBe('E is');
        expect($pembuatSpasiBawaan->generate('A#'))->toBe('A is');
        expect($pembuatSpasiBawaan->generate('Abm'))->toBe('A es minor');
        expect($pembuatSpasiBawaan->generate('G/Eb'))->toBe('G on E es');
        expect($pembuatSpasiBawaan->generate('F/Ab'))->toBe('F on A es');

        // Mode irregular_flats aktif: Eb -> Es, Ab -> As
        expect($pembuatTradisional->generate('Eb'))->toBe('Es');
        expect($pembuatTradisional->generate('Ab'))->toBe('As');
        expect($pembuatTradisional->generate('Abm'))->toBe('As minor');
        expect($pembuatTradisional->generate('G/Eb'))->toBe('G on Es');
        expect($pembuatTradisional->generate('F/Ab'))->toBe('F on As');

        // Tanpa spasi & tanpa irregular flats: Ees, Aes, Eis, Ais
        expect($pembuatGabungReguler->generate('Eb'))->toBe('Ees');
        expect($pembuatGabungReguler->generate('Ab'))->toBe('Aes');
        expect($pembuatGabungReguler->generate('E#'))->toBe('Eis');
        expect($pembuatGabungReguler->generate('A#'))->toBe('Ais');
    });

    test('mengikuti setiap gaya suffix_accidental_style (indonesian, is_es, english)', function () {
        $pembuatBahasaId = new PronunciationGenerator(['suffix_accidental_style' => 'indonesian']);
        $pembuatIsEs = new PronunciationGenerator(['suffix_accidental_style' => 'is_es']);
        $pembuatBahasaEn = new PronunciationGenerator(['suffix_accidental_style' => 'english']);

        expect($pembuatBahasaId->generate('F#m7b5'))->toBe('Fis minor tujuh mol lima');
        expect($pembuatBahasaId->generate('C7#9'))->toBe('C tujuh kres sembilan');
        expect($pembuatBahasaId->generate('C7-5'))->toBe('C tujuh mol lima');

        expect($pembuatIsEs->generate('F#m7b5'))->toBe('Fis minor tujuh es lima');
        expect($pembuatIsEs->generate('C7#9'))->toBe('C tujuh is sembilan');
        expect($pembuatIsEs->generate('C7-5'))->toBe('C tujuh es lima');

        expect($pembuatBahasaEn->generate('F#m7b5'))->toBe('Fis minor tujuh flat lima');
        expect($pembuatBahasaEn->generate('C7#9'))->toBe('C tujuh sharp sembilan');
        expect($pembuatBahasaEn->generate('C7-5'))->toBe('C tujuh flat lima');
    });

    test('mengikuti switch numbers_as_words (on vs off) dan fallback per digit', function () {
        $pembuatAngkaKata = new PronunciationGenerator(['numbers_as_words' => true]);
        $pembuatAngkaDigit = new PronunciationGenerator(['numbers_as_words' => false]);

        expect($pembuatAngkaKata->generate('Cmaj11'))->toBe('C mayor sebelas');
        expect($pembuatAngkaKata->generate('Cmaj13'))->toBe('C mayor tiga belas');
        expect($pembuatAngkaKata->generate('C6/9'))->toBe('C enam sembilan');
        expect($pembuatAngkaKata->generate('C25'))->toBe('C dua lima');

        expect($pembuatAngkaDigit->generate('F#m7'))->toBe('Fis minor 7');
        expect($pembuatAngkaDigit->generate('Cmaj11'))->toBe('C mayor 11');
        expect($pembuatAngkaDigit->generate('Cmaj13'))->toBe('C mayor 13');
        expect($pembuatAngkaDigit->generate('C6/9'))->toBe('C 6 9');
        expect($pembuatAngkaDigit->generate('C69'))->toBe('C 6 9');
        expect($pembuatAngkaDigit->generate('F#m7b5'))->toBe('Fis minor 7 mol 5');
    });

    test('mengikuti switch tts_respelling_enabled tanpa memengaruhi hasil generate()', function () {
        $pembuatNonaktif = new PronunciationGenerator([
            'tts_respelling_enabled' => false,
            'tts_respelling'         => ['Cis' => 'Chis', 'Fis' => 'Phis'],
        ]);

        $pembuatAktif = new PronunciationGenerator([
            'tts_respelling_enabled' => true,
            'tts_respelling'         => ['Cis' => 'Chis', 'Fis' => 'Phis'],
        ]);

        // generate() selalu mengembalikan teks UI bersih tanpa respelling
        expect($pembuatAktif->generate('C#m'))->toBe('Cis minor');
        expect($pembuatAktif->generate('F#m7'))->toBe('Fis minor tujuh');

        // applyTtsRespelling() hanya aktif saat flag true
        expect($pembuatNonaktif->applyTtsRespelling('Cis minor'))->toBe('Cis minor');
        expect($pembuatAktif->applyTtsRespelling('Cis minor'))->toBe('Chis minor');
        expect($pembuatAktif->applyTtsRespelling('Cis on D'))->toBe('Chis on D');
        expect($pembuatAktif->applyTtsRespelling('Fis minor tujuh'))->toBe('Phis minor tujuh');

        // GenerateChordAudio::formatTextForTts mendelegasikan ke applyTtsRespelling
        expect(GenerateChordAudio::formatTextForTts('Cis minor', $pembuatNonaktif))->toBe('Cis minor');
        expect(GenerateChordAudio::formatTextForTts('Cis minor', $pembuatAktif))->toBe('Chis minor');
    });
});
