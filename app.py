APP_NAME = "Git Boss Practice"
APP_VERSION = "1.0.0"
APP_STATUS = "active"


def get_greeting(name: str) -> str:
    return f"[{APP_STATUS.upper()}] Hello, {name}! Welcome to {APP_NAME}."


if __name__ == "__main__":
    print(get_greeting("NguyenGiaBao"))
