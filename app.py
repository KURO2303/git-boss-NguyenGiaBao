APP_NAME = "Git Boss Practice"
APP_VERSION = "1.0.0"
APP_STATUS = "active"


def get_greeting(name: str) -> str:
    return f"[{APP_STATUS.upper()}] Xin chao {name}! Welcome to {APP_NAME} (v{APP_VERSION})."


if __name__ == "__main__":
    print("[DEBUG] Running app...")
    print(get_greeting("NguyenGiaBao"))
