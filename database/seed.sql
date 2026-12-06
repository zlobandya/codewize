USE codewize;

INSERT INTO languages (name, slug, icon, color) VALUES
('Python', 'python', 'python', '#3776AB'),
('JavaScript', 'javascript', 'javascript', '#F7DF1E'),
('Java', 'java', 'java', '#ED8B00'),
('C++', 'cpp', 'cplusplus', '#00599C'),
('C#', 'csharp', 'csharp', '#239120'),
('PHP', 'php', 'php', '#777BB4'),
('Ruby', 'ruby', 'ruby', '#CC342D'),
('Go', 'go', 'go', '#00ADD8'),
('Rust', 'rust', 'rust', '#000000'),
('Swift', 'swift', 'swift', '#F05138'),
('Kotlin', 'kotlin', 'kotlin', '#7F52FF'),
('TypeScript', 'typescript', 'typescript', '#3178C6');

INSERT INTO categories (name, slug, icon) VALUES
('Алгоритмы', 'algorithms', 'git-network'),
('Структуры данных', 'data-structures', 'layers'),
('Строки', 'strings', 'text'),
('Массивы', 'arrays', 'grid'),
('Функции', 'functions', 'code'),
('ООП', 'oop', 'cube'),
('Работа с файлами', 'file-handling', 'file-text'),
('Базы данных', 'databases', 'database'),
('Сортировка', 'sorting', 'arrow-up-down'),
('Рекурсия', 'recursion', 'repeat');

INSERT INTO users (username, email, password, full_name, subscription_tier, is_admin, is_active) VALUES
('admin', 'admin@codewize.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор', 'expert', 1, 1),
('demo', 'demo@codewize.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Демо Пользователь', 'advanced', 0, 1);

INSERT INTO challenges (title, slug, description, difficulty, language_id, category_id, starter_code, solution_code, test_cases, points, solved_count) VALUES
('Hello, World!', 'hello-world', 'Допишите функцию hello. Она должна вернуть строку "Hello, World!".', 'easy', 1, 1, 'def hello():\n    # Верните нужную строку\n    pass', 'def hello():\n    return "Hello, World!"', '{"function":"hello","tests":[{"args":[],"expected":"Hello, World!"}]}', 5, 120),
('Сумма двух чисел', 'sum-two-numbers', 'Допишите функцию add(a, b), которая принимает два числа и возвращает их сумму.', 'easy', 1, 1, 'def add(a, b):\n    # Ваш код здесь\n    pass', 'def add(a, b):\n    return a + b', '{"function":"add","tests":[{"args":[1,2],"expected":3},{"args":[-1,1],"expected":0},{"args":[2.5,0.5],"expected":3.0}]}', 10, 95),
('Числа Фибоначчи', 'fibonacci', 'Допишите функцию fibonacci(n). Для целого n ≥ 0 она должна вернуть n-е число Фибоначчи: F(0)=0, F(1)=1.', 'medium', 1, 1, 'def fibonacci(n):\n    # Ваш код здесь\n    pass', 'def fibonacci(n):\n    if n <= 1:\n        return n\n    return fibonacci(n - 1) + fibonacci(n - 2)', '{"function":"fibonacci","tests":[{"args":[0],"expected":0},{"args":[1],"expected":1},{"args":[5],"expected":5},{"args":[10],"expected":55}]}', 20, 78),
('Палиндром', 'palindrome', 'Допишите функцию is_palindrome(s). Она должна игнорировать регистр букв и пробелы и возвращать true или false.', 'easy', 1, 2, 'def is_palindrome(s):\n    # Ваш код здесь\n    pass', 'def is_palindrome(s):\n    normalized = s.lower().replace(" ", "")\n    return normalized == normalized[::-1]', '{"function":"is_palindrome","tests":[{"args":["radar"],"expected":true},{"args":["Hello"],"expected":false},{"args":["А роза упала на лапу Азора"],"expected":true},{"args":[""],"expected":true}]}', 10, 85),
('Обратный массив', 'reverse-array', 'Допишите функцию reverseArray(arr). Она должна вернуть новый массив с элементами в обратном порядке.', 'easy', 2, 3, 'function reverseArray(arr) {\n    // Ваш код здесь\n}', 'function reverseArray(arr) {\n    return [...arr].reverse();\n}', '{"function":"reverseArray","tests":[{"args":[[1,2,3]],"expected":[3,2,1]},{"args":[[]],"expected":[]},{"args":[["a","b"]],"expected":["b","a"]}]}', 10, 67),
('FizzBuzz', 'fizzbuzz', 'Допишите функцию fizzbuzz(n). Она должна вернуть массив значений от 1 до n: числа, "Fizz" для кратных 3, "Buzz" для кратных 5 и "FizzBuzz" для кратных 15.', 'easy', 1, 1, 'def fizzbuzz(n):\n    # Верните готовый список\n    pass', 'def fizzbuzz(n):\n    result = []\n    for i in range(1, n + 1):\n        if i % 15 == 0:\n            result.append("FizzBuzz")\n        elif i % 3 == 0:\n            result.append("Fizz")\n        elif i % 5 == 0:\n            result.append("Buzz")\n        else:\n            result.append(i)\n    return result', '{"function":"fizzbuzz","tests":[{"args":[1],"expected":[1]},{"args":[5],"expected":[1,2,"Fizz",4,"Buzz"]},{"args":[15],"expected":[1,2,"Fizz",4,"Buzz","Fizz",7,8,"Fizz","Buzz",11,"Fizz",13,14,"FizzBuzz"]}]}', 15, 110),
('Поиск максимального элемента', 'find-max', 'Допишите функцию findMax(arr), которая возвращает максимальное число из непустого массива.', 'easy', 2, 1, 'function findMax(arr) {\n    // Ваш код здесь\n}', 'function findMax(arr) {\n    return Math.max(...arr);\n}', '{"function":"findMax","tests":[{"args":[[1,5,3,9,2]],"expected":9},{"args":[[-10,-3,-20]],"expected":-3},{"args":[[7]],"expected":7}]}', 10, 72);
