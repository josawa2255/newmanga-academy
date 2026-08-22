#!/usr/bin/env python3
"""WordPress(kirinz.tokyo) の ACF から静的LPを生成する。

theme/original/page-newtemp-lp03.php の出力ロジックを移植したもの。
PHPテンプレートを変更したら、こちらも合わせて更新すること。

生成物: index.html と images/ 配下の画像。
既定でWP上の画像をリポジトリに取り込む（--no-localize で無効化）。
"""

import argparse
import hashlib
import html
import json
import os
import re
import sys
import urllib.parse
import urllib.request
from datetime import datetime, timezone, timedelta
from pathlib import Path

API = "https://kirinz.tokyo/modecon/wp-json/wp/v2/pages?slug=manga"
# 漫画事例だけは共用WP(cms.contentsx.jp)から取る。管理画面の
# 「ニューマンガアカデミーに掲載」チェックが付いた作品だけが返る。
WORKS_API = "https://cms.contentsx.jp/wp-json/contentsx/v1/works?site=newmangaacademy"
ROOT = Path(__file__).resolve().parent.parent
JST = timezone(timedelta(hours=9))

# 静的サイトのフッターリンク。PHP版の home_url() 相当を固定値に置き換える。
SITE_URL = "https://newmanga-academy.contentsx.jp/"


def fetch_acf():
    req = urllib.request.Request(API, headers={"User-Agent": "newmanga-academy-build"})
    with urllib.request.urlopen(req, timeout=30) as r:
        data = json.load(r)
    if not data:
        sys.exit("ERROR: WP API がページを返さなかった (slug=manga)")
    page = data[0]
    acf = page.get("acf")
    if not acf:
        sys.exit("ERROR: acf フィールドが REST に出ていない")
    return page, acf


WP_HOST = "kirinz.tokyo"
CMS_HOST = "cms.contentsx.jp"
MEDIA_EXT = (".jpg", ".jpeg", ".png", ".gif", ".webp", ".svg", ".mp4")


def fetch_manga_works(fallback_bg=""):
    """共用WPから漫画事例を取り、LPテンプレートが期待する形に変換する。

    共用WP側には背景画像に相当するフィールドが無いため、kirinz の ACF
    (lp03_manga_works[0].manga_bg_image) の値をセクション共通の背景として流用する。
    """
    req = urllib.request.Request(WORKS_API, headers={"User-Agent": "newmanga-academy-build"})
    with urllib.request.urlopen(req, timeout=30) as r:
        data = json.load(r)
    works = data if isinstance(data, list) else data.get("items", [])

    out = []
    for w in works:
        pages = [p for p in (w.get("gallery") or []) if p]
        if not pages:
            # ページ画像が無い作品はビューアを開けないので載せない
            print(f"  WARN: ページ画像が無いためスキップ: {w.get('title_ja')} ({w.get('id')})",
                  file=sys.stderr)
            continue
        out.append({
            "manga_thumbnail": w.get("thumbnail") or pages[0],
            "manga_title": w.get("title_ja") or "",
            "manga_bg_image": fallback_bg,
            "manga_pages": [{"manga_page_image": p} for p in pages],
        })
    print(f"  漫画事例: 共用WPから {len(out)}作品 "
          f"({', '.join(w['manga_title'] or '(無題)' for w in out) or 'なし'})")
    return out


def local_name(url):
    """WPの画像URLから images/ 配下のファイル名を決める。

    日本語ファイル名やアップロード年月の重複を避けるため、URLのハッシュを
    接頭辞に付ける。拡張子は元のものを保つ。
    """
    path = urllib.parse.urlparse(url).path
    stem, ext = os.path.splitext(os.path.basename(urllib.parse.unquote(path)))
    stem = re.sub(r"[^0-9A-Za-z._-]+", "-", stem).strip("-") or "img"
    digest = hashlib.sha1(url.encode("utf-8")).hexdigest()[:8]
    return f"{digest}-{stem[:60]}{ext.lower()}"


def localize_media(acf, images_dir, verbose=True):
    """ACF内のWP画像URLを images/ 配下の相対パスへ差し替え、実体をDLする。

    描画ロジックより手前で値を書き換えるので、レンダリング側は変更不要。
    既にDL済みのファイルは再取得しない（日次ビルドの無駄打ちを避ける）。
    """
    images_dir.mkdir(parents=True, exist_ok=True)
    mapping = {}

    def walk(node):
        if isinstance(node, dict):
            return {k: walk(v) for k, v in node.items()}
        if isinstance(node, list):
            return [walk(v) for v in node]
        if isinstance(node, str) and node.startswith("http") and (WP_HOST in node or CMS_HOST in node):
            if node.lower().split("?")[0].endswith(MEDIA_EXT):
                if node not in mapping:
                    mapping[node] = local_name(node)
                return f"/images/{mapping[node]}"
        return node

    acf = walk(acf)

    downloaded = skipped = failed = 0
    for url, name in sorted(mapping.items(), key=lambda kv: kv[1]):
        dest = images_dir / name
        if dest.exists() and dest.stat().st_size > 0:
            skipped += 1
            continue
        try:
            # 日本語ファイル名はそのままだと urllib が ascii で送れないためエンコードする
            parts = urllib.parse.urlsplit(url)
            safe_url = urllib.parse.urlunsplit(
                parts._replace(path=urllib.parse.quote(parts.path, safe="/%"))
            )
            req = urllib.request.Request(safe_url, headers={"User-Agent": "newmanga-academy-build"})
            with urllib.request.urlopen(req, timeout=60) as r:
                dest.write_bytes(r.read())
            downloaded += 1
        except Exception as e:  # noqa: BLE001 - 1点の失敗でビルド全体を止めない
            failed += 1
            print(f"  WARN: 取得失敗 {url} ({e})", file=sys.stderr)

    if verbose:
        print(f"  画像: {len(mapping)}点 (新規DL {downloaded} / 既存 {skipped} / 失敗 {failed})")
    if failed:
        # 画像欠けに気付かないままデプロイするのを防ぐ
        sys.exit(f"ERROR: 画像 {failed} 点の取得に失敗した")
    return acf


def esc(v):
    """PHP の esc_attr / esc_html 相当。"""
    return html.escape(str(v or ""), quote=True)


def truthy(v):
    """ACF は未設定を False / '' / None で返すため、PHP の真偽判定に寄せる。"""
    return bool(v) and v not in ("", "0", False)


def rows(acf, key):
    v = acf.get(key)
    return v if isinstance(v, list) else []


def render_manga_carousel(acf, arrow_color):
    """PHP の include_manga_carousel() 相当。"""
    works = rows(acf, "lp03_manga_works")
    title_en = acf.get("lp03_manga_title_en") or ""
    title_ja = acf.get("lp03_manga_title_ja") or ""

    out = ['<section class="lp03-section lp03-manga-section">']
    if title_en or title_ja:
        out.append('<div class="manga-section__title">')
        if title_en:
            out.append(f'<span class="manga-section__title-en">{esc(title_en)}</span>')
        if title_ja:
            out.append(f'<span class="manga-section__title-ja">{esc(title_ja)}</span>')
        out.append("</div>")

    out.append('<div class="manga-carousel">')
    out.append('<div class="manga-carousel__track">')
    for i, w in enumerate(works):
        out.append(f'<div class="manga-carousel__slide" data-work="{i}">')
        out.append('<div class="manga-card">')
        if truthy(w.get("manga_thumbnail")):
            out.append('<div class="manga-card__thumb">')
            out.append(f'<img src="{esc(w["manga_thumbnail"])}" alt="">')
            out.append("</div>")
        if truthy(w.get("manga_title")):
            out.append(f'<p class="manga-card__title">{esc(w["manga_title"])}</p>')
        out.append("</div></div>")
    out.append("</div>")
    out.append(
        f'<button class="manga-carousel__arrow manga-carousel__arrow--prev" '
        f'style="color: {esc(arrow_color)}">&#10094;</button>'
    )
    out.append(
        f'<button class="manga-carousel__arrow manga-carousel__arrow--next" '
        f'style="color: {esc(arrow_color)}">&#10095;</button>'
    )
    out.append("</div></section>")

    # ビューア用データ。PHP版と同じく JSON をそのまま埋め込む。
    works_data = []
    for w in works:
        pages = [p.get("manga_page_image") for p in (w.get("manga_pages") or [])]
        works_data.append({"bg": w.get("manga_bg_image") or "", "pages": [p for p in pages if p]})
    payload = json.dumps(works_data, ensure_ascii=False).replace("</", "<\\/")
    out.append(f'<script type="application/json" id="manga-works-data">{payload}</script>')
    return "\n".join(out)


def render_sections(acf, arrow_color):
    """メインビジュアル + LP画像セクション + 漫画カルーセル挿入。"""
    out = []
    # --- メインビジュアル (section-0) ---
    out.append('<section id="lp03-section-0" class="lp03-section"><div class="mv_inner">')
    if truthy(acf.get("lp03_mv_video")):
        out.append(f'<video width="100%" src="{esc(acf["lp03_mv_video"])}" muted autoplay loop playsinline></video>')
    elif truthy(acf.get("lpmovie")):
        out.append(f'<video width="100%" src="{esc(acf["lpmovie"])}" muted autoplay loop playsinline></video>')
    elif truthy(acf.get("lpimg")):
        out.append(f'<img src="{esc(acf["lpimg"])}" alt="">')
    out.append("</div></section>")

    btn_anim = acf.get("lp03_btn_animation") or "none"
    anim_cls = f" lp03-anim-{btn_anim}" if btn_anim and btn_anim != "none" else ""
    try:
        manga_position = int(acf.get("lp03_manga_position") or 0)
    except (TypeError, ValueError):
        manga_position = 0

    manga_inserted = False
    section_index = 1
    for row in rows(acf, "lp02imgs"):
        img = row.get("lp02img") or ""
        out.append(f'<section id="lp03-section-{section_index}" class="lp03-section">')
        if truthy(row.get("line_url")):
            out.append(
                f'<a id="delay-link" class="line-btn{anim_cls}" data-cats="lineFriendsFollowLink" '
                f'target="_blank" rel="noopener noreferrer" href="{esc(row["line_url"])}">'
                f'<img src="{esc(img)}" alt=""></a>'
            )
        elif truthy(row.get("lp02imglink")):
            out.append(f'<a href="{esc(row["lp02imglink"])}"><img src="{esc(img)}" alt=""></a>')
        elif truthy(row.get("youtube_iframe")):
            # 管理画面で入力された iframe をそのまま出力する（PHP版と同じ挙動）
            out.append(f'<div class="lp03-video-wrap">{row["youtube_iframe"]}</div>')
        elif truthy(row.get("lp03_mp4_video")):
            out.append(
                f'<div class="lp03-video-wrap"><video width="100%" '
                f'src="{esc(row["lp03_mp4_video"])}" controls playsinline></video></div>'
            )
        else:
            out.append(f'<img src="{esc(img)}" alt="">')
        out.append("</section>")

        if manga_position > 0 and section_index == manga_position and not manga_inserted and rows(acf, "lp03_manga_works"):
            manga_inserted = True
            out.append(render_manga_carousel(acf, arrow_color))
        section_index += 1

    if not manga_inserted and rows(acf, "lp03_manga_works"):
        out.append(render_manga_carousel(acf, arrow_color))
    return "\n".join(out)


def render_nav(acf):
    navs = rows(acf, "lp03_nav_buttons")
    if not navs:
        return ""
    out = ['<nav class="lp03-sidebar__nav"><ul>']
    for i, n in enumerate(navs):
        target = n.get("nav_btn_target") if truthy(n.get("nav_btn_target")) else i
        label = n.get("nav_btn_label") or ""
        out.append("<li>")
        out.append(
            f'<a href="#lp03-section-{esc(target)}" class="lp03-nav-btn" data-section="{esc(target)}">'
        )
        if truthy(n.get("nav_btn_image")):
            out.append(f'<img src="{esc(n["nav_btn_image"])}" alt="{esc(label)}" class="lp03-nav-btn__img">')
            if truthy(n.get("nav_btn_image_active")):
                out.append(
                    f'<img src="{esc(n["nav_btn_image_active"])}" alt="{esc(label)}" '
                    f'class="lp03-nav-btn__img--active">'
                )
        else:
            out.append(f"<span>{esc(label)}</span>")
        out.append("</a></li>")
    out.append("</ul></nav>")
    return "\n".join(out)


def build(acf, page):
    arrow_color = acf.get("lp03_manga_arrow_color") or "#333333"
    btn_anim = acf.get("lp03_btn_animation") or "none"
    anim_cls = f" lp03-anim-{btn_anim}" if btn_anim and btn_anim != "none" else ""

    logo = acf.get("lp03_logo") or ""
    header_logo = acf.get("lp03_header_logo") or logo
    entry_btn = acf.get("lp03_entry_btn_image") or ""
    header_entry = acf.get("lp03_header_entry_image") or entry_btn
    entry_url = acf.get("thanksurl") or ""
    line_url = acf.get("lp03_line_url") or ""
    line_btn = acf.get("lp03_line_btn_image") or ""
    slugname = acf.get("slugname") or ""
    site_name = re.sub(r"<[^>]+>", "", page.get("title", {}).get("rendered", "")) or "ニューマンガアカデミー"

    # --- 背景 ---
    bg = ""
    if truthy(acf.get("lp03_bg_image")):
        scroll_cls = "lp03-bg--scroll" if truthy(acf.get("lp03_bg_scroll")) else ""
        bg = (
            f'<div class="lp03-bg pconly {scroll_cls}" '
            f'style="background-image: url(\'{esc(acf["lp03_bg_image"])}\');"></div>'
        )

    # --- ヘッダーのエントリーボタン ---
    header_entry_html = ""
    if line_url:
        if header_entry:
            inner = f'<img src="{esc(header_entry)}" alt="エントリー">'
        elif line_btn:
            inner = f'<img src="{esc(line_btn)}" alt="エントリー">'
        else:
            inner = "<span>エントリー</span>"
        header_entry_html = (
            f'<a href="{esc(line_url)}" class="lp03-header__entry-link" data-cats="lineFriendsFollowLink" '
            f'target="_blank" rel="noopener noreferrer" '
            f"onClick=\"gtag('event','click',{{'event_category':'{esc(slugname)}',"
            f"'event_label':'header_entry','value':'1'}});\">{inner}</a>"
        )

    # --- サイドバーのエントリーボタン ---
    sidebar_entry = ""
    if entry_url:
        inner = f'<img src="{esc(entry_btn)}" alt="エントリー">' if entry_btn else "<span>エントリー</span>"
        sidebar_entry = (
            f'<a href="{esc(entry_url)}" class="lp03-sidebar__entry-link{anim_cls}" '
            f"onClick=\"gtag('event','click',{{'event_category':'{esc(slugname)}',"
            f"'event_label':'sidebar_entry','value':'1'}});\">{inner}</a>"
        )

    # --- 固定LINEボタン ---
    fixed_line = ""
    if line_btn and line_url:
        fixed_line = (
            f'<div class="lp03-fixed-line"><a href="{esc(line_url)}" class="lp03-fixed-line__link{anim_cls}" '
            f'data-cats="lineFriendsFollowLink" target="_blank" rel="noopener noreferrer" '
            f"onClick=\"gtag('event','click',{{'event_category':'{esc(slugname)}',"
            f"'event_label':'fixed_line','value':'1'}});\">"
            f'<img src="{esc(line_btn)}" alt="LINEで詳しく見る"></a></div>'
        )
    elif truthy(acf.get("floatbtn")):
        fixed_line = (
            f'<div class="lp03-fixed-line"><a href="{esc(entry_url)}" class="lp03-fixed-line__link{anim_cls}" '
            f"onClick=\"gtag('event','click',{{'event_category':'{esc(slugname)}',"
            f"'event_label':'fixed_line','value':'1'}});\">"
            f'<img src="{esc(acf["floatbtn"])}" alt=""></a></div>'
        )

    # --- LINE誘導リンク（ページ末尾） ---
    induction = ""
    if truthy(acf.get("is__induction_link")) and truthy(acf.get("induction_link")):
        induction = (
            f'<a href="{esc(acf["induction_link"])}" class="btn_line" data-cats="lineFriendsFollowLink">'
            f'{esc(acf.get("induction_text") or "")}</a>'
        )

    bg_color_style = ""
    if truthy(acf.get("color")):
        bg_color_style = f"<style>html {{ background: #{esc(acf['color'])}; }}</style>"

    year = datetime.now(JST).year
    sections = render_sections(acf, arrow_color)
    nav = render_nav(acf)
    # 管理画面で入力された追加タグ（現在は空だが運用で使われる可能性がある）
    extra_tag = acf.get("tag") or ""
    ad_script = acf.get("l_ad_script") or ""

    return f"""<!doctype html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=2.0, user-scalable=yes" />
<title>{esc(site_name)}</title>
<link rel="stylesheet" type="text/css" href="/css/style_temp03.css">
{bg_color_style}
<script type="text/javascript">
(function(c,l,a,r,i,t,y){{c[a]=c[a]||function(){{(c[a].q=c[a].q||[]).push(arguments)}};
t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);}})(window,document,"clarity","script","mq218izwpy");
</script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=UA-209088333-1"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag() {{ dataLayer.push(arguments); }}
gtag('js', new Date());
gtag('config', 'UA-209088333-1');
</script>
<!-- X conversion tracking base code -->
<script>
!function(e,t,n,s,u,a){{e.twq||(s=e.twq=function(){{s.exe?s.exe.apply(s,arguments):s.queue.push(arguments);
}},s.version='1.1',s.queue=[],u=t.createElement(n),u.async=!0,u.src='https://static.ads-twitter.com/uwt.js',
a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}}(window,document,'script');
twq('config','o3evd');
</script>
<script type="text/javascript">
  twq('event', 'tw-o3evd-rabtz', {{ conversion_id: null, email_address: null, phone_number: null }});
</script>
{extra_tag}
<script src="https://l-tra.com/lp/ltrack_lp.js"></script>
</head>

<body id="totop" class="newlp3-body">
{ad_script}

<!-- ===== PC固定ヘッダー ===== -->
<header class="lp03-header">
  <div class="lp03-header__inner">
    <div class="lp03-header__logo">
      {f'<img src="{esc(header_logo)}" alt="{esc(site_name)}">' if header_logo else ''}
    </div>
    <div class="lp03-header__entry">{header_entry_html}</div>
  </div>
</header>

<!-- ===== PC背景 ===== -->
{bg}

<!-- ===== PCレイアウト ===== -->
<div class="lp03-wrapper">
  <aside class="lp03-sidebar pconly">
    <div class="lp03-sidebar__inner">
      <div class="lp03-sidebar__logo">
        {f'<img src="{esc(logo)}" alt="{esc(site_name)}">' if logo else ''}
      </div>
      {nav}
      <div class="lp03-sidebar__entry">{sidebar_entry}</div>
    </div>
  </aside>

  <main class="lp03-main">
    <div class="lp03-phone-frame">
      <article class="lp03-content">
{sections}
      </article>

      <!-- LINEボタン着地用プレースホルダー -->
      <div class="lp03-line-placeholder"></div>

      <footer class="lp03-footer">
        <section class="footer_menu">
          <ul>
            <li><a href="https://contact-form.jp">お問い合わせ</a></li>
            <li><a href="https://contentsx.jp/privacy" target="_blank" rel="noopener">個人情報保護方針</a></li>
            <li><a href="/tokuteisyouhou.html">特定商取引法に基づく表示</a></li>
            <li><a href="https://contentsx.jp/company" target="_blank">会社概要(ContentsX株式会社)</a></li>
          </ul>
        </section>
        <section id="copyright">
          <p>Copyright &copy;  {year}ContentsX株式会社 All rights reserved.</p>
        </section>
      </footer>
    </div>
  </main>
</div>

{fixed_line}

<!-- 漫画ビューア ポップアップ -->
<div id="manga-viewer-overlay" class="manga-viewer-overlay" style="display:none;">
  <div class="manga-viewer-overlay__bg"></div>
  <div class="manga-viewer__container">
    <button class="manga-viewer__close">&times;</button>
    <div class="manga-viewer__track"></div>
    <button class="manga-viewer__arrow manga-viewer__arrow--prev" style="color: {esc(arrow_color)}">&#10094;</button>
    <button class="manga-viewer__arrow manga-viewer__arrow--next" style="color: {esc(arrow_color)}">&#10095;</button>
    <div class="manga-viewer__counter"><span class="manga-viewer__current">1</span> / <span class="manga-viewer__total">1</span></div>
  </div>
</div>

<script src="/js/lp.js"></script>
{induction}
</body>
</html>
"""


def acf_from_config(cfg):
    """lp-config.json を、描画関数が期待する ACF 相当の dict に変換する。

    kirinz の WP を参照せずにビルドするための経路。画像は既に images/ 配下にあり、
    設定ファイルには相対パス（/images/...）が入っている。
    """
    m = cfg.get("manga") or {}
    return {
        "lp03_logo": cfg.get("logo"),
        "lp03_header_logo": cfg.get("header_logo"),
        "lp03_entry_btn_image": cfg.get("entry_btn_image"),
        "lp03_header_entry_image": cfg.get("header_entry_image"),
        "lp03_line_btn_image": cfg.get("line_btn_image"),
        "lp03_line_url": cfg.get("line_url"),
        "thanksurl": cfg.get("entry_url"),
        "lp03_btn_animation": cfg.get("btn_animation") or "none",
        "lp03_bg_image": cfg.get("bg_image"),
        "lp03_bg_scroll": bool(cfg.get("bg_scroll")),
        "lp03_mv_video": cfg.get("mv_video"),
        "lpimg": cfg.get("mv_image"),
        "lp03_manga_title_en": m.get("title_en", ""),
        "lp03_manga_title_ja": m.get("title_ja", ""),
        "lp03_manga_position": m.get("position", 0),
        "lp03_manga_arrow_color": m.get("arrow_color") or "#333333",
        "lp03_manga_works": [],          # 共用WPから後で差し込む
        "lp03_nav_buttons": [
            {
                "nav_btn_label": n.get("label", ""),
                "nav_btn_image": n.get("image", ""),
                "nav_btn_image_active": n.get("image_active", ""),
                "nav_btn_target": n.get("target", i),
            }
            for i, n in enumerate(cfg.get("nav") or [])
        ],
        "lp02imgs": [
            {
                "lp02img": s.get("image", ""),
                "lp02imglink": s.get("link", ""),
                "line_url": s.get("line_url", ""),
                "youtube_iframe": s.get("youtube_iframe", ""),
            }
            for s in (cfg.get("sections") or [])
        ],
        # 管理画面から任意タグを差し込む機能は静的版では持たない
        "tag": "",
        "l_ad_script": "",
        "color": "",
        "slugname": "",
        "is__induction_link": False,
    }


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--out", default=str(ROOT / "index.html"))
    ap.add_argument(
        "--no-localize",
        action="store_true",
        help="画像をリポジトリに取り込まず、WP上のURLをそのまま参照する",
    )
    ap.add_argument(
        "--no-cms-works",
        action="store_true",
        help="漫画事例を共用WPから取らず、設定ファイル/ACFの値をそのまま使う",
    )
    ap.add_argument(
        "--from-wp",
        action="store_true",
        help="lp-config.json を使わず、kirinz の WP から取得する（移行前の従来動作）",
    )
    args = ap.parse_args()

    config_path = ROOT / "lp-config.json"
    if args.from_wp or not config_path.exists():
        page, acf = fetch_acf()
        src = "kirinz WP"
    else:
        cfg = json.loads(config_path.read_text(encoding="utf-8"))
        acf = acf_from_config(cfg)
        page = {"title": {"rendered": cfg.get("site_name") or "ニューマンガアカデミー"}}
        src = "lp-config.json"
    print(f"  データ元: {src}")

    # 漫画事例は共用WPを正とする。背景画像だけ元データの値を流用する。
    # localize_media より前に差し替えて、共用WPの画像もリポジトリに取り込む。
    if not args.no_cms_works:
        if src == "lp-config.json":
            bg = (json.loads(config_path.read_text(encoding="utf-8")).get("manga") or {}).get("bg_image", "")
        else:
            old = rows(acf, "lp03_manga_works")
            bg = (old[0].get("manga_bg_image") or "") if old else ""
        acf["lp03_manga_works"] = fetch_manga_works(fallback_bg=bg)

    if not args.no_localize:
        acf = localize_media(acf, ROOT / "images")
    html_out = build(acf, page)
    Path(args.out).write_text(html_out, encoding="utf-8")
    print(f"built: {args.out} ({len(html_out)} bytes)")
    print(f"  LP画像: {len(rows(acf, 'lp02imgs'))}件 / ナビ: {len(rows(acf, 'lp03_nav_buttons'))}件 / 漫画: {len(rows(acf, 'lp03_manga_works'))}作品")


if __name__ == "__main__":
    main()
