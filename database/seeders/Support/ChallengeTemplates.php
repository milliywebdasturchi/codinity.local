<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Builds the starter code (shown to the user) and the driver code (hidden wrapper that reads
 * stdin, calls the user's function and prints the result) for the seeded challenges.
 *
 * A spec describes one function:
 *   fn      camelCase function name (Python uses snake_case)
 *   params  list of [name, type] with type: ints (a line of integers), int, line (a text line);
 *           every parameter is read from its own stdin line, in order
 *   returns long | int | bool | ints | ints_sorted (printed in ascending order)
 *
 * Drivers stick to features common to both runners: Judge0 CE (Node 12, Python 3.8, PHP 7.4,
 * Java 13, GCC 9) and Piston (Node 20, Python 3.12, PHP 8.2, Java 15, GCC 10).
 */
class ChallengeTemplates
{
    public const LANGUAGES = ['javascript', 'python', 'php', 'java', 'cpp'];

    public static function starter(string $language, array $spec): string
    {
        $names = implode(', ', array_column($spec['params'], 0));
        $fn = $spec['fn'];
        $hint = 'Yechimingizni shu yerda yozing';

        return match ($language) {
            'javascript' => "function {$fn}({$names}) {\n  // {$hint}\n}\n",
            'python' => 'def '.Str::snake($fn)."({$names}):\n    # {$hint}\n    pass\n",
            'php' => "function {$fn}(".implode(', ', array_map(fn ($name) => '$'.$name, array_column($spec['params'], 0))).") {\n    // {$hint}\n}\n",
            'java' => "class Solution {\n    public ".self::javaType($spec['returns'])." {$fn}(".self::javaParams($spec).") {\n        // {$hint}\n        return ".self::javaDefault($spec['returns']).";\n    }\n}\n",
            'cpp' => self::cppType($spec['returns'])." {$fn}(".self::cppParams($spec).") {\n    // {$hint}\n    return ".self::cppDefault($spec['returns']).";\n}\n",
            default => throw new InvalidArgumentException("Unknown language {$language}"),
        };
    }

    public static function driver(string $language, array $spec): string
    {
        return match ($language) {
            'javascript' => self::javascript($spec),
            'python' => self::python($spec),
            'php' => self::php($spec),
            'java' => self::java($spec),
            'cpp' => self::cpp($spec),
            default => throw new InvalidArgumentException("Unknown language {$language}"),
        };
    }

    private static function javascript(array $spec): string
    {
        $args = [];
        foreach ($spec['params'] as $i => [, $type]) {
            $args[] = match ($type) {
                'ints' => "ints(data[{$i}])",
                'int' => "Number((data[{$i}] || '').trim())",
                'line' => "(data[{$i}] || '').trim()",
            };
        }
        $print = match ($spec['returns']) {
            'bool' => "console.log(result ? 'true' : 'false');",
            'ints' => "console.log(result.join(' '));",
            'ints_sorted' => "console.log(result.slice().sort(function (a, b) { return a - b; }).join(' '));",
            default => 'console.log(String(result));',
        };

        return "{{USER_CODE}}\n\n"
            .";(function () {\n"
            ."  var data = require('fs').readFileSync(0, 'utf8').split('\\n');\n"
            ."  function ints(line) {\n"
            ."    line = (line || '').trim();\n"
            ."    return line === '' ? [] : line.split(/\\s+/).map(Number);\n"
            ."  }\n"
            .'  var result = '.$spec['fn'].'('.implode(', ', $args).");\n"
            ."  {$print}\n"
            ."})();\n";
    }

    private static function python(array $spec): string
    {
        $args = [];
        foreach ($spec['params'] as $i => [, $type]) {
            $args[] = match ($type) {
                'ints' => "[int(x) for x in line({$i}).split()]",
                'int' => "int(line({$i}) or 0)",
                'line' => "line({$i})",
            };
        }
        $print = match ($spec['returns']) {
            'bool' => "print('true' if result else 'false')",
            'ints' => "print(' '.join(str(x) for x in result))",
            'ints_sorted' => "print(' '.join(str(x) for x in sorted(result)))",
            default => 'print(result)',
        };

        return "{{USER_CODE}}\n\n"
            ."def codinity_main():\n"
            ."    import sys\n"
            ."    data = sys.stdin.read().split('\\n')\n\n"
            ."    def line(index):\n"
            ."        return data[index].strip() if index < len(data) else ''\n\n"
            .'    result = '.Str::snake($spec['fn']).'('.implode(', ', $args).")\n"
            ."    {$print}\n\n\n"
            ."codinity_main()\n";
    }

    private static function php(array $spec): string
    {
        $args = [];
        foreach ($spec['params'] as $i => [, $type]) {
            $args[] = match ($type) {
                'ints' => "\$codinityInts(\$codinityLines[{$i}] ?? '')",
                'int' => "intval(trim(\$codinityLines[{$i}] ?? ''))",
                'line' => "trim(\$codinityLines[{$i}] ?? '')",
            };
        }
        $print = match ($spec['returns']) {
            'bool' => "echo \$result ? 'true' : 'false';",
            'ints' => "echo implode(' ', \$result);",
            'ints_sorted' => "sort(\$result);\necho implode(' ', \$result);",
            default => 'echo $result;',
        };

        return "<?php\n{{USER_CODE}}\n\n"
            ."\$codinityLines = preg_split('/\\R/', (string) stream_get_contents(STDIN));\n"
            ."\$codinityInts = function (\$line) {\n"
            ."    \$line = trim((string) \$line);\n"
            ."    return \$line === '' ? [] : array_map('intval', preg_split('/\\s+/', \$line));\n"
            ."};\n"
            .'$result = '.$spec['fn'].'('.implode(', ', $args).");\n"
            ."{$print}\n"
            ."echo \"\\n\";\n";
    }

    private static function java(array $spec): string
    {
        $args = [];
        foreach ($spec['params'] as $i => [, $type]) {
            $args[] = match ($type) {
                'ints' => "ints(line(lines, {$i}))",
                'int' => "Integer.parseInt(line(lines, {$i}).isEmpty() ? \"0\" : line(lines, {$i}))",
                'line' => "line(lines, {$i})",
            };
        }
        $call = 'solution.'.$spec['fn'].'('.implode(', ', $args).')';
        $print = match ($spec['returns']) {
            'bool' => '        boolean result = '.$call.";\n        System.out.println(result ? \"true\" : \"false\");\n",
            'long' => '        long result = '.$call.";\n        System.out.println(result);\n",
            'int' => '        int result = '.$call.";\n        System.out.println(result);\n",
            default => '        int[] result = '.$call.";\n"
                .($spec['returns'] === 'ints_sorted' ? "        Arrays.sort(result);\n" : '')
                ."        StringBuilder out = new StringBuilder();\n"
                ."        for (int i = 0; i < result.length; i++) {\n"
                ."            if (i > 0) {\n                out.append(' ');\n            }\n"
                ."            out.append(result[i]);\n"
                ."        }\n"
                ."        System.out.println(out.toString());\n",
        };

        // Main goes first: Piston runs Java in source-launcher mode, which starts the first class of the file.
        // The user's imports are hoisted into {{USER_IMPORTS}} (ChallengeLanguage::buildProgram).
        return "import java.util.*;\nimport java.io.*;\n{{USER_IMPORTS}}\n\n"
            ."public class Main {\n"
            ."    private static String line(List<String> lines, int index) {\n"
            ."        return index < lines.size() ? lines.get(index).trim() : \"\";\n"
            ."    }\n\n"
            ."    private static int[] ints(String text) {\n"
            ."        if (text.isEmpty()) {\n            return new int[0];\n        }\n"
            ."        String[] parts = text.split(\"\\\\s+\");\n"
            ."        int[] values = new int[parts.length];\n"
            ."        for (int i = 0; i < parts.length; i++) {\n            values[i] = Integer.parseInt(parts[i]);\n        }\n"
            ."        return values;\n"
            ."    }\n\n"
            ."    public static void main(String[] args) throws IOException {\n"
            ."        BufferedReader reader = new BufferedReader(new InputStreamReader(System.in));\n"
            ."        List<String> lines = new ArrayList<String>();\n"
            ."        String current;\n"
            ."        while ((current = reader.readLine()) != null) {\n            lines.add(current);\n        }\n"
            ."        Solution solution = new Solution();\n"
            .$print
            ."    }\n"
            ."}\n\n"
            ."{{USER_CODE}}\n";
    }

    private static function cpp(array $spec): string
    {
        $setup = '';
        $names = [];
        foreach ($spec['params'] as $i => [, $type]) {
            $names[] = "arg{$i}";
            $setup .= match ($type) {
                'ints' => "    vector<int> arg{$i} = codinityInts(codinityLine({$i}));\n",
                'int' => "    int arg{$i} = codinityLine({$i}).empty() ? 0 : stoi(codinityLine({$i}));\n",
                'line' => "    string arg{$i} = codinityLine({$i});\n",
            };
        }
        $call = $spec['fn'].'('.implode(', ', $names).')';
        $print = match ($spec['returns']) {
            'bool' => '    bool result = '.$call.";\n    cout << (result ? \"true\" : \"false\") << endl;\n",
            'long' => '    long long result = '.$call.";\n    cout << result << endl;\n",
            'int' => '    int result = '.$call.";\n    cout << result << endl;\n",
            default => '    vector<int> result = '.$call.";\n"
                .($spec['returns'] === 'ints_sorted' ? "    sort(result.begin(), result.end());\n" : '')
                ."    for (size_t i = 0; i < result.size(); i++) {\n"
                ."        if (i > 0) {\n            cout << ' ';\n        }\n"
                ."        cout << result[i];\n"
                ."    }\n"
                ."    cout << endl;\n",
        };

        return "#include <bits/stdc++.h>\nusing namespace std;\n\n"
            ."{{USER_CODE}}\n\n"
            ."static vector<string> codinityLines;\n\n"
            ."static string codinityLine(size_t index) {\n"
            ."    if (index >= codinityLines.size()) {\n        return \"\";\n    }\n"
            ."    const string& text = codinityLines[index];\n"
            ."    size_t first = text.find_first_not_of(\" \\t\\r\\n\");\n"
            ."    if (first == string::npos) {\n        return \"\";\n    }\n"
            ."    size_t last = text.find_last_not_of(\" \\t\\r\\n\");\n"
            ."    return text.substr(first, last - first + 1);\n"
            ."}\n\n"
            ."static vector<int> codinityInts(const string& text) {\n"
            ."    vector<int> values;\n"
            ."    istringstream stream(text);\n"
            ."    int value;\n"
            ."    while (stream >> value) {\n        values.push_back(value);\n    }\n"
            ."    return values;\n"
            ."}\n\n"
            ."int main() {\n"
            ."    string current;\n"
            ."    while (getline(cin, current)) {\n        codinityLines.push_back(current);\n    }\n"
            .$setup
            .$print
            ."    return 0;\n"
            ."}\n";
    }

    private static function javaType(string $returns): string
    {
        return match ($returns) {
            'long' => 'long',
            'int' => 'int',
            'bool' => 'boolean',
            default => 'int[]',
        };
    }

    private static function javaDefault(string $returns): string
    {
        return match ($returns) {
            'long', 'int' => '0',
            'bool' => 'false',
            default => 'new int[0]',
        };
    }

    private static function javaParams(array $spec): string
    {
        return implode(', ', array_map(fn ($param) => match ($param[1]) {
            'ints' => 'int[] '.$param[0],
            'int' => 'int '.$param[0],
            'line' => 'String '.$param[0],
        }, $spec['params']));
    }

    private static function cppType(string $returns): string
    {
        return match ($returns) {
            'long' => 'long long',
            'int' => 'int',
            'bool' => 'bool',
            default => 'vector<int>',
        };
    }

    private static function cppDefault(string $returns): string
    {
        return match ($returns) {
            'long', 'int' => '0',
            'bool' => 'false',
            default => '{}',
        };
    }

    private static function cppParams(array $spec): string
    {
        return implode(', ', array_map(fn ($param) => match ($param[1]) {
            'ints' => 'vector<int>& '.$param[0],
            'int' => 'int '.$param[0],
            'line' => 'string '.$param[0],
        }, $spec['params']));
    }
}
