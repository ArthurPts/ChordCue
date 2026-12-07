<?php

use App\Jobs\GenerateChordAudio;
use App\Services\ChordTransposer;
use App\Services\PronunciationGenerator;

describe('ChordTransposer Service', function () {
    test('mentranspose nada chord dasar dengan benar', function () {
        $transposerChord = new ChordTransposer();

        expect($transposerChord->transpose('C', 2))->toBe('D');
        expect($transposerChord->transpose('Am', 3))->toBe('Cm');
        expect($transposerChord->transpose('F#m', 1))->toBe('Gm');
        expect($transposerChord->transpose('G', -2))->toBe('F');
        expect($transposerChord->transpose('E', 1))->toBe('F');
        expect($transposerChord->transpose('B', 1))->toBe('C');
    });

    test('mempertahankan skala flat ketika nada asal mengandung flat', function () {
        $transposerChord = new ChordTransposer();

        // Bb (+2) => C (bukan B#)
        expect($transposerChord->transpose('Bb', 2))->toBe('C');
        // Eb (+1) => E
        expect($transposerChord->transpose('Eb', 1))->toBe('E');
        // Ab (-1) => G
        expect($transposerChord->transpose('Ab', -1))->toBe('G');
        // F (-1) => E
        expect($transposerChord->transpose('F', -1))->toBe('E');
    });

    test('mentranspose chord dengan ekstensi kompleks dan slash bass', function () {
        $transposerChord = new ChordTransposer();

        // F#m7 (+1) => Gm7
        expect($transposerChord->transpose('F#m7', 1))->toBe('Gm7');
        // G/B (-2) => F/A
        expect($transposerChord->transpose('G/B', -2))->toBe('F/A');
        // Cmaj7 (+2) => Dmaj7
        expect($transposerChord->transpose('Cmaj7', 2))->toBe('Dmaj7');
        // F#m7/C# (+1) => Gm7/D
        expect($transposerChord->transpose('F#m7/C#', 1))->toBe('Gm7/D');
    });

    test('mengembalikan chord apa adanya jika semitone 0 atau string tidak dapat diurai', function () {
        $transposerChord = new ChordTransposer();

        expect($transposerChord->transpose('Am', 0))->toBe('Am');
        expect($transposerChord->transpose('N.C.', 3))->toBe('N.C.');
        expect($transposerChord->transpose('', 2))->toBe('');
    });

    test('mengekstrak nada akar (root note) dengan benar dan mengabaikan bass slash chord', function () {
        $transposerChord = new ChordTransposer();

        expect($transposerChord->extractRoot('C'))->toBe('C');
        expect($transposerChord->extractRoot('F#m7'))->toBe('F#');
        expect($transposerChord->extractRoot('Bbmaj7'))->toBe('Bb');
        expect($transposerChord->extractRoot('G/B'))->toBe('G');
        expect($transposerChord->extractRoot('Unknown'))->toBeNull();
    });
});

describe('PronunciationGenerator Service', function () {
    test('melafalkan nada A menggunakan huruf A dan aturan Bahasa Indonesia', function () {
        $pembuatPelafalan = new PronunciationGenerator();

        expect($pembuatPelafalan->generate('A'))->toBe('A');
        expect($pembuatPelafalan->generate('Am'))->toBe('A minor');
        expect($pembuatPelafalan->generate('Am7'))->toBe('A minor tujuh');
        expect($pembuatPelafalan->generate('Amaj7'))->toBe('A mayor tujuh');
        expect($pembuatPelafalan->generate('Ab'))->toBe('A es');
        expect($pembuatPelafalan->generate('A#m'))->toBe('A is minor');
        expect($pembuatPelafalan->generate('A/C#'))->toBe('A on Cis');
        expect($pembuatPelafalan->generate('G/A'))->toBe('G on A');
    });

    test('tidak mempengaruhi pelafalan nada lain atau kata yang mengandung huruf a', function () {
        $pembuatPelafalan = new PronunciationGenerator();

        // Kata kualitas dan angka mengikuti aturan Bahasa Indonesia
        expect($pembuatPelafalan->generate('Cmaj7'))->toBe('C mayor tujuh');
        expect($pembuatPelafalan->generate('Bb'))->toBe('Bes');
        expect($pembuatPelafalan->generate('Cadd9'))->toBe('C add sembilan');
        expect($pembuatPelafalan->generate('Caug'))->toBe('C aug');
        expect($pembuatPelafalan->generate('F#m7'))->toBe('Fis minor tujuh');
    });

    test('mendukung berbagai variasi jenis chord, ekstensi, alterasi, dan kombinasi modern', function () {
        $pembuatPelafalan = new PronunciationGenerator();

        // Alterations & Complex extensions
        expect($pembuatPelafalan->generate('F#m7b5'))->toBe('Fis minor tujuh mol lima');
        expect($pembuatPelafalan->generate('C7#9'))->toBe('C tujuh kres sembilan');
        expect($pembuatPelafalan->generate('C7b13'))->toBe('C tujuh mol tiga belas');
        expect($pembuatPelafalan->generate('Cmaj7#11'))->toBe('C mayor tujuh kres sebelas');
        expect($pembuatPelafalan->generate('Cmaj9'))->toBe('C mayor sembilan');
        expect($pembuatPelafalan->generate('CM'))->toBe('C mayor');
        expect($pembuatPelafalan->generate('C11'))->toBe('C sebelas');
        expect($pembuatPelafalan->generate('C13'))->toBe('C tiga belas');
        expect($pembuatPelafalan->generate('Csus4'))->toBe('C sus empat');
        expect($pembuatPelafalan->generate('Csus2'))->toBe('C sus dua');
        expect($pembuatPelafalan->generate('C7sus4'))->toBe('C tujuh sus empat');
        expect($pembuatPelafalan->generate('D+7'))->toBe('D aug tujuh');
        expect($pembuatPelafalan->generate('Cø7'))->toBe('C half dim tujuh');
        expect($pembuatPelafalan->generate('E7alt'))->toBe('E tujuh alt');
        expect($pembuatPelafalan->generate('C6/9'))->toBe('C enam sembilan');
        expect($pembuatPelafalan->generate('C5'))->toBe('C lima');
        expect($pembuatPelafalan->generate('Am(maj7)'))->toBe('A minor mayor tujuh');
        expect($pembuatPelafalan->generate('Ddim'))->toBe('D dim');
    });

    test('menangani slash chord dengan bass bernada sharp atau flat', function () {
        $pembuatPelafalan = new PronunciationGenerator();

        expect($pembuatPelafalan->generate('F#m7/C#'))->toBe('Fis minor tujuh on Cis');
        expect($pembuatPelafalan->generate('C/E'))->toBe('C on E');
        expect($pembuatPelafalan->generate('G/B'))->toBe('G on B');
    });
});

describe('GenerateChordAudio TTS Text Formatter', function () {
    test('menerapkan respelling bawaan (aug -> augg) tanpa mengubah token lain', function () {
        expect(GenerateChordAudio::formatTextForTts('A'))->toBe('A');
        expect(GenerateChordAudio::formatTextForTts('A minor'))->toBe('A minor');
        expect(GenerateChordAudio::formatTextForTts('Cis minor'))->toBe('Cis minor');
        expect(GenerateChordAudio::formatTextForTts('C mayor tujuh'))->toBe('C mayor tujuh');
        expect(GenerateChordAudio::formatTextForTts('D sus empat'))->toBe('D sus empat');
        expect(GenerateChordAudio::formatTextForTts('G on Bes'))->toBe('G on Bes');
        expect(GenerateChordAudio::formatTextForTts('C aug'))->toBe('C augg');
        expect(GenerateChordAudio::formatTextForTts('C aug tujuh'))->toBe('C augg tujuh');
        expect(GenerateChordAudio::formatTextForTts('C Aug sembilan'))->toBe('C augg sembilan');
        expect(GenerateChordAudio::formatTextForTts('C augmented'))->toBe('C augmented');
    });

    test('menerapkan peta tts_respelling ketika tts_respelling_enabled bernilai true', function () {
        $pembuatPelafalan = new PronunciationGenerator([
            'tts_respelling_enabled' => true,
            'tts_respelling'         => [
                'Cis' => 'Chis',
                'sus' => 'suss',
            ],
        ]);

        expect(GenerateChordAudio::formatTextForTts('Cis on D', $pembuatPelafalan))->toBe('Chis on D');
        expect(GenerateChordAudio::formatTextForTts('D sus empat', $pembuatPelafalan))->toBe('D suss empat');
        expect(GenerateChordAudio::formatTextForTts('G on Bes', $pembuatPelafalan))->toBe('G on Bes');
    });

    test('membentuk nama file audio yang unik untuk slash chord tanpa bentrok dengan chord flat', function () {
        expect(GenerateChordAudio::fileName('F#m'))->toBe('fkresm');
        expect(GenerateChordAudio::fileName('F♯m'))->toBe('fkresm');
        expect(GenerateChordAudio::fileName('Bb'))->toBe('bb');
        expect(GenerateChordAudio::fileName('G/B'))->toBe('gonb');
        expect(GenerateChordAudio::fileName('Gb'))->toBe('gb');
        expect(GenerateChordAudio::fileName('D/F#'))->toBe('donfkres');
        expect(GenerateChordAudio::fileName('A/C#'))->toBe('aonckres');
        expect(GenerateChordAudio::fileName('Bb/D'))->toBe('bbond');
    });
});

