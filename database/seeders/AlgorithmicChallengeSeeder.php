<?php

namespace Database\Seeders;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\Role;
use App\Models\Technology;
use App\Models\User;
use Database\Seeders\Support\ChallengeTemplates;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Original algorithmic problems for the in-browser editor. Safe to run repeatedly:
 * problems are matched by slug, languages by (challenge, language), and the tests are replaced.
 * Run: php artisan db:seed --class=AlgorithmicChallengeSeeder
 */
class AlgorithmicChallengeSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ChallengeCategorySeeder::class);
        $this->call(TechnologySeeder::class);

        $authorId = $this->authorId();
        $technologyIds = $this->languageTechnologyIds();

        DB::transaction(function () use ($authorId, $technologyIds) {
            foreach (self::definitions() as $definition) {
                $challenge = Challenge::updateOrCreate(['slug' => $definition['slug']], [
                    'category_id' => ChallengeCategory::where('slug', $definition['category'])->value('id'),
                    'author_id' => $authorId,
                    'title' => $definition['title'],
                    'summary' => $definition['summary'],
                    'instructions' => $definition['instructions'],
                    'difficulty' => $definition['difficulty'],
                    'format' => 'independent',
                    'status' => 'published',
                    'is_premium' => false,
                    'time_limit_ms' => 2000,
                    'memory_limit_kb' => 128000,
                    'published_at' => now(),
                ]);
                $challenge->technologies()->sync($technologyIds);

                foreach (ChallengeTemplates::LANGUAGES as $language) {
                    $challenge->languages()->updateOrCreate(['language' => $language], [
                        'starter_code' => ChallengeTemplates::starter($language, $definition['spec']),
                        'driver_code' => ChallengeTemplates::driver($language, $definition['spec']),
                    ]);
                }

                $challenge->tests()->delete();
                foreach ($definition['tests'] as $position => [$input, $expected, $sample]) {
                    $challenge->tests()->create([
                        'input' => $input,
                        'expected_output' => $expected,
                        'is_sample' => $sample,
                        'position' => $position + 1,
                    ]);
                }
            }
        });
    }

    /** One technology tag per editor language; found by name because administrators edit the list. */
    private function languageTechnologyIds(): array
    {
        $ids = [];
        foreach (['JavaScript' => 'javascript', 'Python' => 'python', 'PHP' => 'php', 'Java' => 'java', 'C++' => 'cpp'] as $name => $slug) {
            $technology = Technology::where('name', $name)->first()
                ?? Technology::firstOrCreate(['slug' => $slug], ['name' => $name, 'category' => 'language']);
            $ids[] = $technology->id;
        }

        return $ids;
    }

    private function authorId(): int
    {
        $id = User::where('email', 'expert@codinity.test')->value('id')
            ?? User::whereHas('roles', fn ($query) => $query->whereIn('slug', ['expert', 'administrator']))->value('id')
            ?? User::value('id');

        return $id ?? throw new RuntimeException('Create a user first: the problems need an author.');
    }

    /**
     * @return array<int, array{slug: string, title: string, summary: string, category: string, difficulty: string, instructions: string, spec: array, tests: array<int, array{0: string, 1: string, 2: bool}>}>
     */
    public static function definitions(): array
    {
        return [
            [
                'slug' => 'sum-of-even-numbers',
                'title' => 'Juft sonlar yig‘indisi',
                'summary' => 'Massivdagi barcha juft sonlarning yig‘indisini toping.',
                'category' => 'arrays',
                'difficulty' => 'beginner',
                'instructions' => "Sizga butun sonlardan iborat massiv beriladi. Massivdagi barcha juft sonlarning yig‘indisini hisoblab qaytaring. Juft son bo‘lmasa, javob 0 bo‘ladi.\n\n"
                    ."Kirish formati\nBitta qatorda massiv elementlari bo‘sh joy bilan ajratilgan.\n\n"
                    ."Chiqish formati\nBitta butun son: juft sonlar yig‘indisi.\n\n"
                    ."Cheklovlar\n1 ≤ massiv uzunligi ≤ 1000\n-1 000 000 ≤ element ≤ 1 000 000\n\n"
                    .'Siz faqat sumEven funksiyasini yozasiz: u massivni oladi va yig‘indini qaytaradi. Kirishni o‘qish va natijani chiqarishni tizim o‘zi bajaradi.',
                'spec' => ['fn' => 'sumEven', 'params' => [['nums', 'ints']], 'returns' => 'long'],
                'tests' => [
                    ['1 2 3 4 5 6', '12', true],
                    ['7 9 11', '0', true],
                    ['-2 -4 5', '-6', true],
                    ['10', '10', false],
                    ['0 0 0', '0', false],
                    ['1000000 2000 -3 999999 -1000000', '2000', false],
                    ['-8 -7 -6 -5 -4 -3 -2 -1', '-20', false],
                ],
            ],
            [
                'slug' => 'palindrome-string',
                'title' => 'Palindrom satr',
                'summary' => 'Satr harflari va raqamlariga qarab palindrom ekanini aniqlang.',
                'category' => 'strings',
                'difficulty' => 'beginner',
                'instructions' => "Satr berilgan. Faqat lotin harflari va raqamlarni hisobga oling: katta-kichik harf farq qilmaydi, bo‘sh joy va tinish belgilari e’tiborsiz qoldiriladi. Shu belgilar ketma-ketligi ikkala tomondan bir xil o‘qilsa, satr palindrom hisoblanadi.\n\n"
                    ."Kirish formati\nBitta qator: tekshiriladigan satr.\n\n"
                    ."Chiqish formati\nPalindrom bo‘lsa true, aks holda false (kichik harflar bilan).\n\n"
                    ."Cheklovlar\n1 ≤ satr uzunligi ≤ 100 000\nSatrda faqat ASCII belgilar bor; kamida bitta harf yoki raqam mavjud.\n\n"
                    .'Siz faqat isPalindrome funksiyasini yozasiz: u satrni oladi va true yoki false qaytaradi.',
                'spec' => ['fn' => 'isPalindrome', 'params' => [['s', 'line']], 'returns' => 'bool'],
                'tests' => [
                    ['A man, a plan, a canal: Panama', 'true', true],
                    ['race a car', 'false', true],
                    ['No lemon, no melon', 'true', true],
                    ['abc', 'false', false],
                    ['12321', 'true', false],
                    ['Was it a car or a cat I saw?', 'true', false],
                    ['0P', 'false', false],
                    ['Madam, I\'m Adam', 'true', false],
                ],
            ],
            [
                'slug' => 'balanced-brackets',
                'title' => 'Qavslar balansi',
                'summary' => 'Qavslar to‘g‘ri juftlangan va to‘g‘ri tartibda yopilganini tekshiring.',
                'category' => 'strings',
                'difficulty' => 'junior',
                'instructions' => "Satrda faqat ( ) [ ] { } belgilari bor. Satr to‘g‘ri bo‘lishi uchun har bir ochuvchi qavs o‘zining yopuvchi qavsi bilan juftlanishi va qavslar bir-birining ichida to‘g‘ri tartibda yopilishi kerak. Masalan, ([]) to‘g‘ri, ([)] esa noto‘g‘ri.\n\n"
                    ."Kirish formati\nBitta qator: qavslar ketma-ketligi.\n\n"
                    ."Chiqish formati\nTo‘g‘ri bo‘lsa true, aks holda false.\n\n"
                    ."Cheklovlar\n1 ≤ satr uzunligi ≤ 10 000\n\n"
                    .'Siz faqat isBalanced funksiyasini yozasiz: u satrni oladi va true yoki false qaytaradi. Maslahat: stek ishlating.',
                'spec' => ['fn' => 'isBalanced', 'params' => [['s', 'line']], 'returns' => 'bool'],
                'tests' => [
                    ['()[]{}', 'true', true],
                    ['([)]', 'false', true],
                    ['{[()]}', 'true', true],
                    ['((', 'false', false],
                    [')(', 'false', false],
                    ['(((())))[]', 'true', false],
                    ['{[}]', 'false', false],
                    [']', 'false', false],
                    ['{{[[(())]]}}', 'true', false],
                ],
            ],
            [
                'slug' => 'two-sum-indices',
                'title' => 'Ikki son yig‘indisi',
                'summary' => 'Yig‘indisi berilgan songa teng bo‘lgan ikki elementning indekslarini toping.',
                'category' => 'arrays',
                'difficulty' => 'junior',
                'instructions' => "Butun sonlar massivi va target soni berilgan. Yig‘indisi aynan target ga teng bo‘lgan ikki elementni toping va ularning indekslarini (0 dan boshlab) qaytaring. Aynan bitta yechim mavjudligi kafolatlangan, bitta elementni ikki marta ishlatib bo‘lmaydi.\n\n"
                    ."Kirish formati\n1-qator: massiv elementlari bo‘sh joy bilan.\n2-qator: target soni.\n\n"
                    ."Chiqish formati\nIkkita indeks o‘sish tartibida, bo‘sh joy bilan ajratilgan (masalan: 0 1).\n\n"
                    ."Cheklovlar\n2 ≤ massiv uzunligi ≤ 10 000\n-100 000 000 ≤ element, target ≤ 100 000 000\n\n"
                    .'Siz faqat twoSum funksiyasini yozasiz: u massiv va target ni oladi va ikki indeksdan iborat massiv qaytaradi (tartibi muhim emas, tizim o‘zi saralab chiqaradi).',
                'spec' => ['fn' => 'twoSum', 'params' => [['nums', 'ints'], ['target', 'int']], 'returns' => 'ints_sorted'],
                'tests' => [
                    ["2 7 11 15\n9", '0 1', true],
                    ["3 2 4\n6", '1 2', true],
                    ["3 3\n6", '0 1', true],
                    ["-1 -2 -3 -4 -5\n-8", '2 4', false],
                    ["1 5 8 12 20 7\n27", '4 5', false],
                    ["0 4 3 0\n0", '0 3', false],
                    ["10 20 30 40 50 60 70 80 90 100\n190", '8 9', false],
                ],
            ],
            [
                'slug' => 'fibonacci-nth',
                'title' => 'Fibonachchi n-hadi',
                'summary' => 'Fibonachchi ketma-ketligining n-hadini hisoblang.',
                'category' => 'math',
                'difficulty' => 'beginner',
                'instructions' => "Fibonachchi ketma-ketligi: F(0) = 0, F(1) = 1, keyingi har bir had oldingi ikkitasining yig‘indisiga teng: F(n) = F(n-1) + F(n-2). n berilganda F(n) ni toping.\n\n"
                    ."Kirish formati\nBitta butun son n.\n\n"
                    ."Chiqish formati\nBitta butun son: F(n).\n\n"
                    ."Cheklovlar\n0 ≤ n ≤ 70\n\n"
                    .'Siz faqat fib funksiyasini yozasiz: u n ni oladi va F(n) ni qaytaradi. Maslahat: rekursiyaning o‘rniga sikl ishlating, aks holda vaqt limiti oshib ketadi.',
                'spec' => ['fn' => 'fib', 'params' => [['n', 'int']], 'returns' => 'long'],
                'tests' => [
                    ['10', '55', true],
                    ['1', '1', true],
                    ['20', '6765', true],
                    ['0', '0', false],
                    ['2', '1', false],
                    ['50', '12586269025', false],
                    ['70', '190392490709135', false],
                ],
            ],
            [
                'slug' => 'valid-anagram',
                'title' => 'Anagramma tekshiruvi',
                'summary' => 'Ikki satrdan biri ikkinchisining harflarini qayta joylashtirib hosil bo‘ladimi?',
                'category' => 'strings',
                'difficulty' => 'junior',
                'instructions' => "Ikki satr berilgan. Agar birinchi satrning harflarini qayta joylashtirib ikkinchi satrni hosil qilish mumkin bo‘lsa (har bir harf aynan shuncha marta qatnashsa), ular anagramma deyiladi.\n\n"
                    ."Kirish formati\n1-qator: birinchi satr.\n2-qator: ikkinchi satr.\n\n"
                    ."Chiqish formati\nAnagramma bo‘lsa true, aks holda false.\n\n"
                    ."Cheklovlar\n1 ≤ satr uzunligi ≤ 100 000\nSatrlarda faqat kichik lotin harflari (a-z) bor.\n\n"
                    .'Siz faqat isAnagram funksiyasini yozasiz: u ikki satrni oladi va true yoki false qaytaradi.',
                'spec' => ['fn' => 'isAnagram', 'params' => [['a', 'line'], ['b', 'line']], 'returns' => 'bool'],
                'tests' => [
                    ["listen\nsilent", 'true', true],
                    ["hello\nworld", 'false', true],
                    ["abc\nab", 'false', false],
                    ["aabbcc\nccbbaa", 'true', false],
                    ["rat\ncar", 'false', false],
                    ["a\na", 'true', false],
                    ["aab\nabb", 'false', false],
                ],
            ],
            [
                'slug' => 'first-unique-char',
                'title' => 'Birinchi takrorlanmas belgi',
                'summary' => 'Satrda faqat bir marta uchraydigan birinchi belgining o‘rnini toping.',
                'category' => 'strings',
                'difficulty' => 'junior',
                'instructions' => "Satr berilgan. Satrda faqat bir marta uchraydigan belgilar ichidan eng chapdagisining indeksini (0 dan boshlab) qaytaring. Bunday belgi bo‘lmasa, -1 qaytaring.\n\n"
                    ."Kirish formati\nBitta qator: kichik lotin harflaridan iborat satr.\n\n"
                    ."Chiqish formati\nBitta butun son: indeks yoki -1.\n\n"
                    ."Cheklovlar\n1 ≤ satr uzunligi ≤ 100 000\n\n"
                    .'Siz faqat firstUniqueChar funksiyasini yozasiz: u satrni oladi va indeksni qaytaradi. Maslahat: har bir harf necha marta uchrashini sanang.',
                'spec' => ['fn' => 'firstUniqueChar', 'params' => [['s', 'line']], 'returns' => 'int'],
                'tests' => [
                    ['swiss', '1', true],
                    ['aabb', '-1', true],
                    ['level', '2', true],
                    ['abcabc', '-1', false],
                    ['xxyz', '2', false],
                    ['z', '0', false],
                    ['aabbcdd', '4', false],
                ],
            ],
            [
                'slug' => 'rotate-array-k',
                'title' => 'Massivni k qadam aylantirish',
                'summary' => 'Massivni o‘ng tomonga k qadam aylantiring.',
                'category' => 'arrays',
                'difficulty' => 'middle',
                'instructions' => "Butun sonlar massivi va k soni berilgan. Massivni o‘ng tomonga k qadam aylantiring: har qadamda oxirgi element massiv boshiga o‘tadi. Masalan, [1, 2, 3, 4] massivni 1 qadam aylantirsak, [4, 1, 2, 3] hosil bo‘ladi. k massiv uzunligidan katta bo‘lishi mumkin.\n\n"
                    ."Kirish formati\n1-qator: massiv elementlari bo‘sh joy bilan.\n2-qator: k soni.\n\n"
                    ."Chiqish formati\nAylantirilgan massiv, elementlar bo‘sh joy bilan ajratilgan.\n\n"
                    ."Cheklovlar\n1 ≤ massiv uzunligi ≤ 100 000\n0 ≤ k ≤ 1 000 000 000\n-1 000 000 ≤ element ≤ 1 000 000\n\n"
                    .'Siz faqat rotateArray funksiyasini yozasiz: u massiv va k ni oladi va yangi massivni qaytaradi. Maslahat: k ni massiv uzunligiga bo‘lgandagi qoldiqdan foydalaning, k qadamni birma-bir bajarish vaqt limitiga sig‘maydi.',
                'spec' => ['fn' => 'rotateArray', 'params' => [['nums', 'ints'], ['k', 'int']], 'returns' => 'ints'],
                'tests' => [
                    ["1 2 3 4 5 6 7\n3", '5 6 7 1 2 3 4', true],
                    ["1 2 3\n1", '3 1 2', true],
                    ["-1 -100 3 99\n2", '3 99 -1 -100', true],
                    ["1 2\n5", '2 1', false],
                    ["5\n10", '5', false],
                    ["1 2 3 4\n0", '1 2 3 4', false],
                    ["1 2 3 4 5\n10", '1 2 3 4 5', false],
                    ["1 2 3\n1000000000", '3 1 2', false],
                ],
            ],
        ];
    }
}
