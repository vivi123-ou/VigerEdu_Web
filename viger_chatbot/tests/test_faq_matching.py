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


def test_vietnamese_syllables_do_not_cause_wrong_topic():
    fee = {"id": "hoc_phi", "title": "Học phí ở Đức", "keywords": ["hoc phi", "hoc phi o duc"], "answer": "Miễn phí.", "suggestions": []}
    prep = {"id": "du_bi", "title": "Dự bị đại học", "keywords": ["du bi", "hoc du bi"], "answer": "Studienkolleg.", "suggestions": []}
    eng = engine([fee, prep, WHY])
    # "thạc sĩ ở Đức" thiếu đúng chữ mang nghĩa "phí" => không được ra học phí
    assert ask(eng, "du học thạc sĩ ở Đức").intent != "faq:hoc_phi"
    assert ask(eng, "học ở Đức mấy năm").intent != "faq:hoc_phi"
    # "chuẩn bị" không phải "dự bị"
    assert ask(eng, "du học Đức cần chuẩn bị gì").intent != "faq:du_bi"
    # Vẫn trả lời đúng khi có đủ chữ mang nghĩa, dù đảo thứ tự
    assert ask(eng, "ở Đức học phí thế nào").intent == "faq:hoc_phi"
    assert ask(eng, "học dự bị ở đâu").intent == "faq:du_bi"


def test_bundled_faq_still_answers_as_before():
    eng = RuleEngine(Catalog.from_excel(), faq=load_faq())
    assert ask(eng, "Học phí ở Đức").intent.startswith("faq:")
    assert ask(eng, "Trường ở Berlin").intent != "fallback"


def test_school_and_region_suggestions_are_hidden_until_enabled(monkeypatch):
    eng = RuleEngine(Catalog.from_excel(), faq=load_faq())
    catalog_chips = {"Trường ở Berlin", "Trường ở München", "ĐH Ứng dụng ở Sachsen", "Bang Sachsen thế nào",
                     "Trường công lập ở Bayern", "ĐH Ứng dụng công lập ở Bayern"}
    for q in ["trường đại học", "Trường ở Berlin", "Học phí ở Đức", "Xin chào", "abc xyz", "chi phí sinh hoạt"]:
        sugg = ask(eng, q).suggestions
        assert not catalog_chips & set(sugg), (q, sugg)
    assert not eng._is_catalog_query("Dự bị đại học là gì")

    monkeypatch.setenv("CHATBOT_SCHOOL_SUGGESTIONS", "1")  # bật lại khi đã có danh sách mới
    assert "Trường ở Berlin" in ask(eng, "abc xyz").suggestions
