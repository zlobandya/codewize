USE codewize;

-- Обновление формата тестов для уже созданной базы данных.
UPDATE challenges SET
    description = 'Допишите функцию hello. Она должна вернуть строку "Hello, World!".',
    starter_code = 'def hello():\n    # Верните нужную строку\n    pass',
    solution_code = 'def hello():\n    return "Hello, World!"',
    test_cases = '{"function":"hello","tests":[{"args":[],"expected":"Hello, World!"}]}'
WHERE slug = 'hello-world';

UPDATE challenges SET
    description = 'Допишите функцию add(a, b), которая принимает два числа и возвращает их сумму.',
    test_cases = '{"function":"add","tests":[{"args":[1,2],"expected":3},{"args":[-1,1],"expected":0},{"args":[2.5,0.5],"expected":3.0}]}'
WHERE slug = 'sum-two-numbers';

UPDATE challenges SET
    description = 'Допишите функцию fibonacci(n). Для целого n ≥ 0 она должна вернуть n-е число Фибоначчи: F(0)=0, F(1)=1.',
    test_cases = '{"function":"fibonacci","tests":[{"args":[0],"expected":0},{"args":[1],"expected":1},{"args":[5],"expected":5},{"args":[10],"expected":55}]}'
WHERE slug = 'fibonacci';

UPDATE challenges SET
    description = 'Допишите функцию is_palindrome(s). Она должна игнорировать регистр букв и пробелы и возвращать true или false.',
    solution_code = 'def is_palindrome(s):\n    normalized = s.lower().replace(" ", "")\n    return normalized == normalized[::-1]',
    test_cases = '{"function":"is_palindrome","tests":[{"args":["radar"],"expected":true},{"args":["Hello"],"expected":false},{"args":["А роза упала на лапу Азора"],"expected":true},{"args":[""],"expected":true}]}'
WHERE slug = 'palindrome';

UPDATE challenges SET
    description = 'Допишите функцию reverseArray(arr). Она должна вернуть новый массив с элементами в обратном порядке.',
    solution_code = 'function reverseArray(arr) {\n    return [...arr].reverse();\n}',
    test_cases = '{"function":"reverseArray","tests":[{"args":[[1,2,3]],"expected":[3,2,1]},{"args":[[]],"expected":[]},{"args":[["a","b"]],"expected":["b","a"]}]}'
WHERE slug = 'reverse-array';

UPDATE challenges SET
    description = 'Допишите функцию fizzbuzz(n). Она должна вернуть массив значений от 1 до n: числа, "Fizz" для кратных 3, "Buzz" для кратных 5 и "FizzBuzz" для кратных 15.',
    starter_code = 'def fizzbuzz(n):\n    # Верните готовый список\n    pass',
    solution_code = 'def fizzbuzz(n):\n    result = []\n    for i in range(1, n + 1):\n        if i % 15 == 0:\n            result.append("FizzBuzz")\n        elif i % 3 == 0:\n            result.append("Fizz")\n        elif i % 5 == 0:\n            result.append("Buzz")\n        else:\n            result.append(i)\n    return result',
    test_cases = '{"function":"fizzbuzz","tests":[{"args":[1],"expected":[1]},{"args":[5],"expected":[1,2,"Fizz",4,"Buzz"]},{"args":[15],"expected":[1,2,"Fizz",4,"Buzz","Fizz",7,8,"Fizz","Buzz",11,"Fizz",13,14,"FizzBuzz"]}]}'
WHERE slug = 'fizzbuzz';

UPDATE challenges SET
    description = 'Допишите функцию findMax(arr), которая возвращает максимальное число из непустого массива.',
    test_cases = '{"function":"findMax","tests":[{"args":[[1,5,3,9,2]],"expected":9},{"args":[[-10,-3,-20]],"expected":-3},{"args":[[7]],"expected":7}]}'
WHERE slug = 'find-max';

UPDATE challenges c
SET solved_count = (
    SELECT COUNT(DISTINCT s.user_id)
    FROM submissions s
    WHERE s.challenge_id = c.id AND s.status = 'correct'
);
