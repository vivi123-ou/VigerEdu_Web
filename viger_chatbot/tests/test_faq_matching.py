"""So khớp tri thức: câu hỏi tiêu biểu là từ khóa, khớp theo từ không cần đúng thứ tự, không khớp nhầm."""
from chatbot.data import Catalog
from chatbot.knowledge import prepare
from chatbot.rules import RuleEngine, load_faq

WHY = {"id": "vi_sao", "title": "Vì sao nên du học Đức",
       "keywords": ["tai sao chon du hoc duc", "loi ich du hoc duc", "uu diem du hoc duc"],
       "answer": "Đức có hệ thống đại học đa dạng.", "suggestions": []}
VISA = {"id": "visa", "title": "Hồ sơ visa du học", "keywords": ["visa du hoc", "xin visa"],
        "answer": "Hồ sơ visa gồm...", "suggestions": []}


def engine(items):
    return RuleEngine(Catalog.from_excel(), faq=prepare(items))


def ask(eng, text):
    return eng.reply([{"role": "user", "content": text}])


def test_title_and_reordered_words_match():
    eng = engine([WHY, VISA])
    for q in ["Vì sao nên du học Đức", "Vì sao nên du học Đức?", "Tại sao chọn du học Đức?",
              "Du học Đức có lợi ích gì", "du học đức có ưu điểm gì vậy", "Tại sao mình nên chọn du học Đức."]:
        assert ask(eng, q).intent == "faq:vi_sao", q


def test_no_false_match():
    eng = engine([WHY, VISA])
    # "visa du hoc" (3 từ) cần đủ cả 3 từ => "du học nghề" không được khớp visa
    assert ask(eng, "du học nghề").intent != "faq:visa"
    assert ask(eng, "học phí bao nhiêu").intent not in ("faq:vi_sao", "faq:visa")
    # Khớp nguyên cụm vẫn được ưu tiên hơn khớp theo từ
    assert ask(eng, "xin visa du học Đức").intent == "faq:visa"


def test_bundled_faq_still_answers_as_before():
    eng = RuleEngine(Catalog.from_excel(), faq=load_faq())
    assert ask(eng, "Học phí ở Đức").intent.startswith("faq:")
    assert ask(eng, "Trường ở Berlin").intent != "fallback"
