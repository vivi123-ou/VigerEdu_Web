{{-- CSS dùng chung cho danh sách bài viết (layouts.category và trang Blog tổng). Dùng: @push('styles') @include(...) @endpush --}}
  <style>
    /* Trang danh sách chuyên mục: nền trắng, đường kẻ mảnh, một màu nhấn (đỏ Viger) dùng có chủ đích */
    .cat-page { background: var(--bg-main); border-top: 1px solid var(--border-light); }
    .cat-layout {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 48px;
      padding: 56px 20px 80px;
      max-width: 80rem;
      margin: 0 auto;
    }
    @media (min-width: 1024px) {
      .cat-layout { grid-template-columns: minmax(0, 1fr) 320px; gap: 56px; padding: 72px 24px 96px; }
      .cat-layout.is-single { grid-template-columns: minmax(0, 1fr); }
    }
    @media (min-width: 1024px) { .cat-layout.is-single .cat-grid { grid-template-columns: repeat(3, 1fr); } }
    .cat-heading {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      gap: 16px;
      padding-bottom: 16px;
      margin-bottom: 32px;
      border-bottom: 1px solid var(--border-color);
    }
    .cat-heading h2 { margin: 0; font-size: 1.375rem; font-weight: 600; color: var(--text-primary); }
    .cat-heading span { font-size: 0.875rem; color: var(--text-muted); font-variant-numeric: tabular-nums; }
    .cat-muted { color: var(--text-muted); font-size: 0.875rem; }

    /* Danh mục + ngày */
    .cat-post-meta {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      font-size: 0.8125rem;
      color: var(--text-muted);
      margin-bottom: 8px;
    }
    .cat-post-badge { color: var(--accent-main); font-weight: 600; }
    .cat-post-badge + time::before { content: '·'; margin-right: 8px; color: var(--border-color); }

    /* Bài nổi bật: ảnh lớn bên trái, nội dung bên phải trên nền trắng */
    .cat-featured {
      display: grid;
      grid-template-columns: 1fr;
      gap: 24px;
      padding: 16px;
      margin-bottom: 40px;
      background: var(--bg-white);
      border: 1px solid #e6e1d6;
      border-radius: 16px;
      box-shadow: 0 2px 6px rgba(18, 38, 63, 0.06), 0 12px 32px -16px rgba(18, 38, 63, 0.18);
      text-decoration: none;
      transition: box-shadow 0.2s ease, transform 0.2s ease;
    }
    .cat-featured:hover { transform: translateY(-3px); box-shadow: 0 4px 10px rgba(18, 38, 63, 0.08), 0 20px 40px -16px rgba(18, 38, 63, 0.26); }
    @media (min-width: 768px) { .cat-featured { grid-template-columns: 1.5fr 1fr; gap: 32px; align-items: center; padding: 16px 32px 16px 16px; } }
    .cat-featured-img { aspect-ratio: 1.91 / 1; border-radius: 10px; overflow: hidden; background: var(--bg-main); }
    .cat-featured-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cat-featured-label {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 0.8125rem;
      font-weight: 600;
      color: var(--accent-main);
      margin-bottom: 12px;
    }
    .cat-featured-label::before { content: ''; width: 20px; height: 2px; background: var(--accent-main); }
    .cat-featured-title {
      color: var(--text-primary);
      font-size: clamp(1.5rem, 2.4vw, 2rem);
      font-weight: 600;
      line-height: 1.3;
      margin: 0 0 12px;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
      transition: color 0.2s ease;
    }
    .cat-featured:hover .cat-featured-title { color: var(--accent-main); }
    .cat-featured-excerpt {
      color: var(--text-secondary);
      font-size: 1rem;
      line-height: 1.65;
      margin: 0 0 20px;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    /* Lưới thẻ */
    .cat-grid { display: grid; grid-template-columns: 1fr; gap: 24px; }
    @media (min-width: 640px) { .cat-grid { grid-template-columns: repeat(2, 1fr); gap: 32px 24px; } }
    .cat-card {
      display: flex;
      flex-direction: column;
      background: #eef1f5; /* xám nhạt ngả navy, tách khỏi nền kem của trang */
      border: 1px solid #dce2ea;
      box-shadow: 0 1px 3px rgba(18, 38, 63, 0.06), 0 6px 16px -10px rgba(18, 38, 63, 0.18);
      border-radius: 12px;
      overflow: hidden;
      text-decoration: none;
      height: 100%;
      transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .cat-card:hover {
      transform: translateY(-3px);
      border-color: #c7d0dc;
      box-shadow: 0 4px 10px rgba(18, 38, 63, 0.08), 0 16px 32px -14px rgba(18, 38, 63, 0.28);
    }
    /* Ảnh theo tỷ lệ poster 1.91:1 để không cắt chữ */
    .cat-card-img { aspect-ratio: 1.91 / 1; background: #e2e7ee; border-bottom: 1px solid #dce2ea; }
    .cat-card-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cat-card-body { padding: 16px 20px 20px; display: flex; flex-direction: column; flex: 1; }
    .cat-card-title {
      color: var(--text-primary);
      font-size: 1.0625rem;
      font-weight: 600;
      line-height: 1.45;
      margin: 0 0 8px;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
      transition: color 0.2s ease;
    }
    .cat-card:hover .cat-card-title { color: var(--accent-main); }
    .cat-card-excerpt {
      color: var(--text-secondary);
      font-size: 0.9rem;
      line-height: 1.6;
      margin: 0 0 16px;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .cat-card-link { margin-top: auto; font-size: 0.875rem; font-weight: 600; color: var(--text-primary); transition: color 0.2s ease; }
    .cat-card:hover .cat-card-link, .cat-featured:hover .cat-card-link { color: var(--accent-main); }
    .cat-card:focus-visible, .cat-featured:focus-visible, .cat-sidebar-item:focus-visible, .cat-page-link:focus-visible {
      outline: 2px solid var(--accent-main);
      outline-offset: 4px;
    }

    /* Không có bài */
    .cat-empty { text-align: center; padding: 56px 24px; border: 1px dashed var(--border-color); border-radius: 12px; }
    .cat-empty svg { width: 40px; height: 40px; color: var(--text-muted); margin-bottom: 12px; }
    .cat-empty p { color: var(--text-muted); font-size: 1rem; margin: 0; }

    /* Phân trang */
    .cat-pagination { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 8px; margin-top: 48px; }
    .cat-page-link {
      min-width: 40px;
      height: 40px;
      padding: 0 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 8px;
      border: 1px solid var(--border-color);
      background: var(--bg-white);
      color: var(--text-primary);
      font-weight: 500;
      font-size: 0.9rem;
      font-variant-numeric: tabular-nums;
      text-decoration: none;
      transition: color 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;
    }
    .cat-page-link:hover { border-color: var(--text-primary); }
    .cat-page-link.active { background: var(--text-primary); border-color: var(--text-primary); color: #fff; }
    .cat-page-gap { color: var(--text-muted); padding: 0 4px; }

    /* Cột bài mới nhất */
    @media (min-width: 1024px) { .cat-sidebar { position: sticky; top: 112px; align-self: start; } }
    .cat-sidebar-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--text-primary);
      margin: 0;
      padding-left: 12px;
      border-left: 3px solid var(--accent-main);
    }
    .cat-sidebar-list { display: flex; flex-direction: column; background: var(--bg-white); border: 1px solid #e6e1d6; border-radius: 12px; padding: 0 16px; margin-top: 16px; }
    .cat-sidebar-item:last-child { border-bottom: 0; }
    .cat-sidebar-item {
      display: flex;
      gap: 16px;
      align-items: flex-start;
      padding: 16px 0;
      border-bottom: 1px solid var(--border-color);
      text-decoration: none;
      color: var(--text-primary);
    }
    .cat-sidebar-thumb { width: 120px; aspect-ratio: 1.91 / 1; flex-shrink: 0; border-radius: 8px; overflow: hidden; background: var(--bg-main); }
    .cat-sidebar-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cat-sidebar-text {
      font-size: 0.9375rem;
      font-weight: 600;
      line-height: 1.4;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
      transition: color 0.2s ease;
    }
    .cat-sidebar-item:hover .cat-sidebar-text { color: var(--accent-main); }
    .cat-sidebar-date { display: block; margin-top: 4px; font-size: 0.8125rem; color: var(--text-muted); }
    .cat-sidebar-list > .cat-muted { padding: 16px 0; }
  </style>
