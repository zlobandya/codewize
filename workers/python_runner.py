import ast
import contextlib
import io
import json
import sys


SAFE_BUILTINS = {
    "abs": abs,
    "all": all,
    "any": any,
    "bool": bool,
    "dict": dict,
    "enumerate": enumerate,
    "filter": filter,
    "float": float,
    "int": int,
    "len": len,
    "list": list,
    "map": map,
    "max": max,
    "min": min,
    "pow": pow,
    "print": print,
    "range": range,
    "reversed": reversed,
    "round": round,
    "set": set,
    "sorted": sorted,
    "str": str,
    "sum": sum,
    "tuple": tuple,
    "zip": zip,
}


def validate_tree(tree):
    for node in ast.walk(tree):
        if isinstance(node, (ast.Import, ast.ImportFrom, ast.Global, ast.Nonlocal)):
            raise ValueError("Импорт модулей и глобальные переменные в учебных решениях отключены.")
        if isinstance(node, ast.Name) and node.id.startswith("__"):
            raise ValueError("Служебные имена Python использовать нельзя.")
        if isinstance(node, ast.Attribute) and node.attr.startswith("__"):
            raise ValueError("Доступ к служебным атрибутам Python запрещён.")


def pick_function(namespace, requested):
    if requested:
        candidate = namespace.get(requested)
        if not callable(candidate):
            raise ValueError(f"Функция {requested} не найдена.")
        return candidate

    functions = [value for key, value in namespace.items() if not key.startswith("_") and callable(value)]
    return functions[0] if functions else None


def normalize_stdout(value):
    value = value.strip()
    if not value:
        return None
    lines = value.splitlines()
    return lines[0] if len(lines) == 1 else lines


def execute_test(compiled, requested_function, args):
    namespace = {"__builtins__": SAFE_BUILTINS}
    output = io.StringIO()
    with contextlib.redirect_stdout(output):
        exec(compiled, namespace, namespace)
        function = pick_function(namespace, requested_function)
        result = function(*args) if function else None

    if result is None:
        result = normalize_stdout(output.getvalue())
    json.dumps(result, ensure_ascii=False)
    return result


class ProgramOutput(io.StringIO):
    limit = 8192

    def write(self, text):
        remaining = self.limit - self.tell()
        if len(text) > remaining:
            super().write(text[:remaining])
            raise ValueError("Превышен допустимый объём вывода программы.")
        return super().write(text)


def run_program(compiled):
    namespace = {"__builtins__": SAFE_BUILTINS}
    output = ProgramOutput()
    error_message = None
    try:
        with contextlib.redirect_stdout(output):
            exec(compiled, namespace, namespace)
    except Exception as error:
        error_message = f"{type(error).__name__}: {error}"
    return {"output": output.getvalue(), "program_error": error_message}


def main():
    try:
        payload = json.load(sys.stdin)
        code = payload.get("code", "")
        tree = ast.parse(code, mode="exec")
        validate_tree(tree)
        compiled = compile(tree, "<solution>", "exec")
    except SyntaxError as error:
        print(json.dumps({"fatal_error": f"Синтаксическая ошибка, строка {error.lineno}: {error.msg}"}, ensure_ascii=False))
        return
    except Exception as error:
        print(json.dumps({"fatal_error": str(error)}, ensure_ascii=False))
        return

    if payload.get("run_only"):
        print(json.dumps(run_program(compiled), ensure_ascii=False))
        return

    results = []
    for test in payload.get("tests", []):
        try:
            actual = execute_test(compiled, payload.get("function"), test.get("args", []))
            results.append({"actual": actual})
        except Exception as error:
            results.append({"error": f"{type(error).__name__}: {error}"})

    print(json.dumps({"results": results}, ensure_ascii=False))


if __name__ == "__main__":
    main()
