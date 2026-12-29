<?php
// إعدادات الجلسة: تحديد كوكي آمن وتفعيل وضع strict لمنع قبول معرف جلسة غير معروف.
ini_set("session.use_strict_mode", "1");
ini_set("session.use_only_cookies", "1");
ini_set("session.use_trans_sid", "0");
session_set_cookie_params([
    "httponly" => true,
    "secure" => (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"),
    "samesite" => "Lax"
]);
session_start();

// رؤوس حماية عامة للنسخة التجريبية؛ إعدادات CSP وHSTS تبقى مسؤولية خادم النشر.
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: geolocation=(), camera=(), microphone=()");

if (!isset($_SESSION["demo_visit_count"])) {
    $_SESSION["demo_visit_count"] = 0;
}
$_SESSION["demo_visit_count"]++;

$demoMessage = "";
$visitorName = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $visitorName = trim((string) ($_POST["visitor_name"] ?? ""));

    $validLength = preg_match('/^.{1,50}$/us', $visitorName) === 1;
    $hasControlCharacters = preg_match('/[\x00-\x1F\x7F]/', $visitorName) === 1;

    if ($visitorName !== "" && $validLength && !$hasControlCharacters) {
        $demoMessage = "مرحباً " . htmlspecialchars($visitorName, ENT_QUOTES, "UTF-8") . "! تم استلام الاسم بواسطة PHP.";
    } elseif ($visitorName !== "") {
        $demoMessage = "الاسم غير صالح؛ يرجى استخدام 50 حرفاً كحد أقصى دون أحرف تحكم.";
    } else {
        $demoMessage = "يرجى إدخال اسم.";
    }
}

$pageTitle = "حلقة بحث: اختبار الاختراق وVPN مقابل Proxy";
$serverTime = date("Y-m-d H:i");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?> — محمد نور الدين الحسين</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap');
    :root {
      --bg-base: #12171f;
      --bg-surface: #19212c;
      --bg-elevated: #202a37;
      --accent-teal: #2a9d8f;
      --accent-slate: #4f83b3;
    }
    body {
      font-family: 'Tajawal', system-ui, -apple-system, sans-serif;
      background-color: var(--bg-base);
      color: #dce3ec;
      overflow-x: hidden;
    }
    .ltr-code {
      direction: ltr;
      unicode-bidi: embed;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
    @keyframes packetSlide {
      0% { right: 5%; opacity: 0; }
      15% { opacity: 1; }
      85% { opacity: 1; }
      100% { right: 82%; opacity: 0; }
    }
    .packet-anim {
      animation: packetSlide 1.3s ease-in-out forwards;
    }

    /* Clean Light-Mode 3D Flip Cards */
    .flip-card {
      perspective: 1000px;
      cursor: pointer;
    }
    .flip-inner {
      position: relative;
      width: 100%;
      min-height: 168px;
      transition: transform 0.52s cubic-bezier(0.4, 0.2, 0.2, 1);
      transform-style: preserve-3d;
    }
    .flip-card.flipped .flip-inner {
      transform: rotateY(180deg);
    }
    .flip-front, .flip-back {
      position: absolute;
      inset: 0;
      backface-visibility: hidden;
      -webkit-backface-visibility: hidden;
      border-radius: 0.65rem;
      padding: 1.1rem;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .flip-back {
      transform: rotateY(180deg);
    }
  </style>
</head>
<body class="min-h-screen">

  <!-- Soft 3-Tone Academic Top Bar (Deep Navy + Calm Teal + Warm Slate) -->
  <header class="sticky top-0 z-30 bg-[#161d27] border-b border-slate-800">
    <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2.5">
        <span class="w-2.5 h-8 rounded-full bg-gradient-to-b from-[#1e3a5f] to-[#0f766e]"></span>
        <div>
          <div class="font-extrabold text-base text-slate-100">حلقة بحث: أمن الويب وWeb 3</div>
          <div class="text-xs text-slate-500">محمد نور الدين الحسين • بإشراف: م. عبد الله الحاج عمر</div>
        </div>
      </div>

      <nav class="flex flex-wrap items-center gap-1" aria-label="التنقل الرئيسي">
        <button data-tab="overview" class="nav-btn px-3 py-1.5 rounded-md text-sm font-bold bg-[#2a527a] text-slate-100">الرئيسية</button>
        <button data-tab="pentest" class="nav-btn px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:bg-[#202a37] hover:text-teal-300">1. اختبار الاختراق</button>
        <button data-tab="vpn" class="nav-btn px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:bg-[#202a37] hover:text-sky-300">2. VPN وProxy</button>
        <button data-tab="refs" class="nav-btn px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:bg-[#202a37]">الأسئلة والمراجع</button>
      </nav>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 py-8 space-y-8">

    <!-- Demo PHP only: server data and a simple validated form -->
    <section class="rounded-xl border border-teal-700/50 bg-[#19212c] p-4 md:p-5">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <div class="mt-1 text-xs text-slate-400">
            وقت الخادم: <span class="ltr-code text-slate-200"><?= htmlspecialchars($serverTime, ENT_QUOTES, "UTF-8") ?></span>
            &nbsp;•&nbsp;
            زيارات الجلسة الحالية: <span class="text-slate-200"><?= $_SESSION["demo_visit_count"] ?></span>
          </div>
        </div>

        <form method="post" action="" class="flex flex-col sm:flex-row gap-2">
          <label for="visitorName" class="sr-only">الاسم</label>
          <input
            id="visitorName"
            name="visitor_name"
            type="text"
            maxlength="50"
            value="<?= htmlspecialchars($visitorName, ENT_QUOTES, "UTF-8") ?>"
            placeholder="اكتب اسمك"
            class="rounded-lg bg-[#141a23] border border-slate-700 px-3 py-2 text-sm text-slate-100 focus:outline-none focus:border-teal-600"
          />
          <button type="submit" class="rounded-lg bg-[#1f7a70] hover:bg-[#298d82] px-4 py-2 text-sm font-bold text-white transition">
            إرسال
          </button>
        </form>
      </div>

      <?php if ($demoMessage !== ""): ?>
        <div class="mt-3 rounded-lg border border-slate-700 bg-[#141b24] px-3 py-2 text-sm text-slate-200">
          <?= $demoMessage ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- ==================== VIEW 1: OVERVIEW ==================== -->
    <section id="view-overview" class="app-view space-y-6">
      <div class="bg-[#19212c] border border-slate-800 border-t-4 border-t-[#2a9d8f] rounded-xl p-6 md:p-8 space-y-4 shadow-sm">
        <div class="inline-block text-xs font-bold text-teal-300 bg-[#162c2e] border border-[#2a9d8f]/50 px-2.5 py-0.5 rounded-full">
          ورقة بحثية ومختبر تفاعلي
        </div>
        <h1 class="text-2xl md:text-3xl font-extrabold text-slate-100 leading-snug">
          اختبار الاختراق (Penetration Testing) ومقارنة VPN مع Proxy
        </h1>
        <p class="text-slate-400 text-base leading-relaxed">
          يعرض هذا الموقع خلاصة الورقتين البحثيتين بأسلوب أكاديمي مبسّط ومنظّم، مدعّماً بأربع تجارب تفاعلية حية (فحص المنافذ، وحقن قواعد البيانات SQL Injection وترقيعها، وتصوّر طبقات OSI، ولاقط الحزم Packet Sniffer)، بالإضافة إلى بطاقات الأسئلة القابلة للقلب واختبار الفهم السريع.
        </p>
        <div class="flex flex-wrap gap-2.5 pt-2">
          <button data-jump="pentest" class="jump-btn px-4 py-2 rounded-lg bg-[#237a70] hover:bg-[#2a9185] text-slate-100 font-bold text-sm transition">
            الانتقال إلى اختبار الاختراق
          </button>
          <button data-jump="vpn" class="jump-btn px-4 py-2 rounded-lg bg-[#2a527a] hover:bg-[#336391] text-slate-100 font-bold text-sm transition">
            الانتقال إلى VPN وProxy
          </button>
          <button data-jump="refs" class="jump-btn px-4 py-2 rounded-lg bg-[#202a37] hover:bg-[#283444] text-slate-200 border border-slate-700 font-bold text-sm transition">
            الأسئلة التفاعلية والمراجع
          </button>
        </div>
      </div>

      <!-- Two-Column Research Summary with Soft Accent Borders -->
      <div class="grid md:grid-cols-2 gap-5">
        <div class="bg-[#19212c] border border-slate-800 border-r-4 border-r-[#2a9d8f] rounded-xl p-6 space-y-3 shadow-sm">
          <h2 class="text-lg font-extrabold text-slate-100">1. اختبار الاختراق (Penetration Testing)</h2>
          <p class="text-sm text-slate-400 leading-relaxed">
            محاكاة هجوم سيبراني مُصرّح به قانونياً وفق معيار <strong>NIST SP 800-115</strong> ومنهجية <strong>OWASP WSTG</strong> لكشف الثغرات واستغلالها فعلياً قبل المهاجمين.
          </p>
          <ul class="text-xs text-slate-400 space-y-1.5 list-disc pr-4">
            <li>يغطي المراحل الأربع الرسمية في NIST SP 800-115 (القسم 5.2).</li>
            <li>يتضمن <strong>محاكي فحص المنافذ (Port Scanner)</strong> و<strong>محاكي SQL Injection</strong>.</li>
            <li>موثّق ببيانات معيار <strong>PentestEval (نوفمبر 2026)</strong> وتقييمات <strong>OpenAI GPT-6 Cyber / GPT-6.2 (نوفمبر 2026)</strong> ومنصة Immunefi.</li>
          </ul>
          <button data-jump="pentest" class="jump-btn text-sm font-bold text-teal-400 hover:underline pt-1 inline-block">فتح القسم والتجارب ←</button>
        </div>

        <div class="bg-[#19212c] border border-slate-800 border-r-4 border-r-[#4f83b3] rounded-xl p-6 space-y-3 shadow-sm">
          <h2 class="text-lg font-extrabold text-slate-100">2. الشبكة الخاصة الافتراضية (VPN) والخادم الوسيط (Proxy)</h2>
          <p class="text-sm text-slate-400 leading-relaxed">
            مقارنة معمارية وأمنية بين نفق الـ VPN المشفر (<strong>NIST SP 800-77r1</strong>) والخادم الوسيط (<strong>IETF RFC 1928</strong>) وتأثيرهما على الخصوصية والأداء.
          </p>
          <ul class="text-xs text-slate-400 space-y-1.5 list-disc pr-4">
            <li>يتضمن <strong>مستكشف طبقات OSI التفاعلي</strong> (الطبقة 3 مقابل الطبقة 5/7).</li>
            <li>يتضمن <strong>محاكي لاقط الحزم (Packet Sniffer)</strong> لمقارنة النص الواضح والتشفير.</li>
            <li>موثّق ببيانات دراسة <strong>MDPI Computers (2025)</strong> ودراسة الصمود <strong>MDPI Cryptography (أغسطس 2026)</strong> ومجموعة <strong>VPNBench (أكتوبر 2026)</strong>.</li>
          </ul>
          <button data-jump="vpn" class="jump-btn text-sm font-bold text-sky-400 hover:underline pt-1 inline-block">فتح القسم والتجارب ←</button>
        </div>
      </div>

      <!-- Clean Academic Summary Table -->
      <div class="bg-[#19212c] border border-slate-800 rounded-xl p-5 overflow-x-auto shadow-sm">
        <h3 class="text-sm font-extrabold text-slate-100 mb-3">ملخص الأرقام المرجعية الموثّقة في البحثين (تحديث نوفمبر 2026)</h3>
        <table class="w-full text-xs md:text-sm text-right border-collapse">
          <thead>
            <tr class="border-b border-slate-800 text-slate-400 bg-[#141b24]">
              <th class="py-2.5 px-3 font-bold">المؤشر العلمي</th>
              <th class="py-2.5 px-3 font-bold">القيمة الموثّقة</th>
              <th class="py-2.5 px-3 font-bold">المصدر الرسمي / الورقة المحكّمة</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/80 text-slate-300">
            <tr>
              <td class="py-2.5 px-3 font-medium">استغلال الثغرات (ExploitGym) وكشف ثغرات الويب بدون كود مصدري</td>
              <td class="py-2.5 px-3 font-bold text-teal-400 ltr-code text-right">48.5% vs. 32.1% (GPT-6 Cyber vs. GPT-5.6) • 40.3% vs. 32.0% (vs. GPT-6 Astra)</td>
              <td class="py-2.5 px-3">OpenAI GPT-6 Cyber &amp; GPT-6.2 System Card (نوفمبر 2026)</td>
            </tr>
            <tr>
              <td class="py-2.5 px-3 font-medium">معدل نجاح اختبار الاختراق الشامل عبر 346 مهمة (12 سيناريو)</td>
              <td class="py-2.5 px-3 font-bold text-teal-400 ltr-code text-right">39% (تفاعلي) / 31% (مؤتمت) • 3%–6% (وكلاء مستقلون)</td>
              <td class="py-2.5 px-3">PentestEval — Yang &amp; Deng et al. (نوفمبر 2026)</td>
            </tr>
            <tr>
              <td class="py-2.5 px-3 font-medium">قيمة أصول Web 3 المحمية عبر برامج مكافآت الثغرات</td>
              <td class="py-2.5 px-3 font-bold text-teal-400 ltr-code text-right">$190B+ (330+ Projects)</td>
              <td class="py-2.5 px-3">Immunefi Official (نوفمبر 2026)</td>
            </tr>
            <tr>
              <td class="py-2.5 px-3 font-medium">معدل نقل TCP في بيئة VMware (WireGuard مقابل OpenVPN)</td>
              <td class="py-2.5 px-3 font-bold text-sky-400 ltr-code text-right">210.64 Mbps vs. 110.34 Mbps (فقدان حزم 12.35% مقابل 47.01%)</td>
              <td class="py-2.5 px-3">MDPI Computers, 14(8), 326 (أغسطس 2025)</td>
            </tr>
            <tr>
              <td class="py-2.5 px-3 font-medium">تفوّق سرعة WireGuard على OpenVPN على نفس المعالج (تعدد الأنوية)</td>
              <td class="py-2.5 px-3 font-bold text-sky-400 ltr-code text-right">3.4× (UDP) / 4.9× (TCP) • OpenVPN يهبط إلى 4.83 Mbps تحت 1% فقدان</td>
              <td class="py-2.5 px-3">GhostShield Benchmark (2026) &amp; MDPI Cryptography (أغسطس 2026)</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ==================== VIEW 2: PENETRATION TESTING ==================== -->
    <section id="view-pentest" class="app-view hidden space-y-6">
      <div class="border-b border-slate-800 pb-3 flex flex-wrap items-end justify-between gap-2">
        <div>
          <span class="text-xs font-bold text-teal-400">الورقة البحثية الأولى</span>
          <h2 class="text-2xl font-extrabold text-slate-100">1. اختبار الاختراق (Penetration Testing)</h2>
        </div>
        <p class="text-xs text-slate-500">NIST SP 800-115 • OWASP Top 10:2025 &amp; WSTG v4.2 • PentestEval &amp; GPT-6 Cyber (نوفمبر 2026)</p>
      </div>

      <!-- Definition & 3-Box Switcher -->
      <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-3 shadow-sm">
          <h3 class="text-base font-extrabold text-slate-100">التعريف والهدف (المحاور 1–3)</h3>
          <p class="text-sm text-slate-300 leading-relaxed">
            هو تقييم أمني يحاكي هجمات حقيقية ومُصرّحاً بها قانونياً للتحايل على الضوابط الأمنية في تطبيق ويب أو شبكة أو عقد ذكي، بهدف إثبات قابلية الاستغلال قبل المهاجمين.
          </p>
          <p class="text-xs text-teal-200 bg-[#16282a] border-r-2 border-[#2a9d8f] p-3 leading-relaxed rounded">
            <strong>مثال توضيحي:</strong> مثل استئجار خبير أقفال مرخّص لمحاولة فتح خزنة مصرف فعلياً، ثم تقديم تقرير لإغلاق نقاط الضعف قبل الافتتاح.
          </p>
          <ul class="text-xs text-slate-400 space-y-1.5 list-disc pr-4">
            <li>يعالج قصور الماسحات الآلية (الإنذارات الكاذبة) ويكشف ثغرات منطق الأعمال والعقود الذكية في Web 3 (مثل Reentrancy).</li>
          </ul>
        </div>

        <div class="lg:col-span-7 bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-4 shadow-sm">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base font-extrabold text-slate-100">أنماط الاختبار حسب مستوى المعرفة</h3>
            <div class="flex gap-1.5">
              <button data-box="black" class="box-mode-btn px-3 py-1 rounded-md text-xs font-bold bg-[#2a527a] text-slate-100">الصندوق الأسود</button>
              <button data-box="gray" class="box-mode-btn px-3 py-1 rounded-md text-xs font-medium bg-[#202a37] text-slate-300 hover:bg-[#293545]">الصندوق الرمادي</button>
              <button data-box="white" class="box-mode-btn px-3 py-1 rounded-md text-xs font-medium bg-[#202a37] text-slate-300 hover:bg-[#293545]">الصندوق الأبيض</button>
            </div>
          </div>
          <div id="boxModeContent" class="rounded-lg bg-[#141b24] border border-slate-800 p-4 space-y-3"></div>
        </div>
      </div>

      <!-- Official 4-Phase NIST SP 800-115 Pipeline -->
      <div class="bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-base font-extrabold text-slate-100">المراحل الأربع القياسية وفق NIST SP 800-115 (القسم 5.2)</h3>
          <span id="phaseBadge" class="text-xs font-bold text-teal-400 bg-[#162c2e] px-2.5 py-0.5 rounded-full">المرحلة 1 من 4</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" id="phaseButtons">
          <button data-phase="0" class="phase-btn p-2.5 rounded-lg text-xs font-bold text-right border bg-[#162c2e] border-[#2a9d8f] text-teal-200">1. التخطيط (Planning)</button>
          <button data-phase="1" class="phase-btn p-2.5 rounded-lg text-xs font-medium text-right border bg-[#202a37] border-slate-700 text-slate-300 hover:bg-[#283444]">2. الاستكشاف (Discovery)</button>
          <button data-phase="2" class="phase-btn p-2.5 rounded-lg text-xs font-medium text-right border bg-[#202a37] border-slate-700 text-slate-300 hover:bg-[#283444]">3. الهجوم (Attack)</button>
          <button data-phase="3" class="phase-btn p-2.5 rounded-lg text-xs font-medium text-right border bg-[#202a37] border-slate-700 text-slate-300 hover:bg-[#283444]">4. التقرير (Reporting)</button>
        </div>

        <div id="phaseDetail" class="rounded-lg bg-[#141b24] border border-slate-800 p-4 grid md:grid-cols-12 gap-4 items-center"></div>
      </div>

      <!-- NEW INTERACTIVE DEMO A: PORT & SERVICE SCANNER (DISCOVERY PHASE) -->
      <div class="bg-[#19212c] border border-slate-800 border-t-4 border-t-[#2a9d8f] rounded-xl p-5 space-y-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h3 class="text-base font-extrabold text-slate-100">التجربة التفاعلية (أ): محاكي فحص المنافذ والسطح الهجومي (Nmap Discovery Demo)</h3>
            <p class="text-xs text-slate-500">اضغط لبدء المسح الشبكي لخادم ويب تدريبي ومشاهدة كيف يكتشف المختبر المنافذ المفتوحة والخدمات المكشوفة</p>
          </div>
          <button id="runPortScanBtn" type="button" class="px-4 py-2 rounded-lg bg-[#237a70] hover:bg-[#2a9185] text-slate-100 font-bold text-xs transition">
            بدء فحص المنافذ (TCP Scan)
          </button>
        </div>

        <div id="portScanGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5"></div>
        <div id="portScanSummary" class="text-xs text-slate-400 bg-[#141b24] border border-slate-800 rounded-lg p-3">
          اضغط على زر «بدء فحص المنافذ» لمحاكاة مرحلة الاستكشاف (Discovery) وتحديد الخدمات المكشوفة على الهدف.
        </div>
      </div>

      <!-- INTERACTIVE DEMO B: SQL INJECTION LAB (ATTACK & REMEDIATION PHASE) -->
      <div class="bg-[#19212c] border border-slate-800 border-t-4 border-t-[#2a9d8f] rounded-xl p-5 space-y-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
          <div>
            <h3 class="text-base font-extrabold text-slate-100">التجربة التفاعلية (ب): محاكي ثغرة SQL Injection (CWE-89) وترقيعها</h3>
            <p class="text-xs text-slate-500">جرّب إرسال حمولة الاختراق في الوضع المصاب ثم فعّل الترقيع الآمن لمشاهدة الفرق</p>
          </div>
          <div class="flex items-center gap-2.5">
            <span id="sqliModeLabel" class="text-xs font-bold text-rose-400">الحالة: استعلام غير آمن</span>
            <button id="toggleSqliPatch" type="button" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition">
              تفعيل الترقيع الآمن
            </button>
          </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-5">
          <div class="lg:col-span-5 space-y-3">
            <div class="flex flex-wrap gap-1.5">
              <button type="button" data-u="admin_web3" data-p="wrongpass" class="sqli-preset px-2.5 py-1 rounded bg-[#202a37] hover:bg-[#293545] text-xs text-slate-200 border border-slate-700">دخول خاطئ</button>
              <button type="button" data-u="admin'" data-p="123" class="sqli-preset px-2.5 py-1 rounded bg-[#2a2316] hover:bg-[#352c1b] text-xs text-amber-200 border border-amber-700/60">فحص الخطأ (admin')</button>
              <button type="button" data-u="' OR '1'='1' --" data-p="none" class="sqli-preset px-2.5 py-1 rounded bg-[#2b181d] hover:bg-[#381f26] text-xs text-rose-200 border border-rose-800/60">حمولة الاختراق (' OR '1'='1' --)</button>
            </div>

            <form id="sqliForm" class="space-y-3">
              <div>
                <label for="sqliUser" class="block text-xs font-medium text-slate-300 mb-1">اسم المستخدم (Username)</label>
                <input id="sqliUser" type="text" value="' OR '1'='1' --" class="ltr-code w-full rounded-lg bg-[#141a23] border border-slate-700 px-3 py-2 text-sm text-slate-100 focus:outline-none focus:border-teal-600" />
              </div>
              <div>
                <label for="sqliPass" class="block text-xs font-medium text-slate-300 mb-1">كلمة المرور (Password)</label>
                <input id="sqliPass" type="text" value="none" class="ltr-code w-full rounded-lg bg-[#141a23] border border-slate-700 px-3 py-2 text-sm text-slate-100 focus:outline-none focus:border-teal-600" />
              </div>
              <button type="submit" class="w-full py-2 rounded-lg bg-[#2a527a] hover:bg-[#336391] text-slate-100 font-bold text-sm transition">
                تنفيذ الطلب
              </button>
            </form>

            <div class="rounded-lg bg-[#141b24] p-3 border border-slate-800 space-y-1">
              <div class="text-[11px] font-bold text-slate-500">استعلام SQL المنفّذ:</div>
              <div id="liveSqlPreview" class="ltr-code text-xs text-rose-400 break-all leading-relaxed"></div>
            </div>
          </div>

          <div class="lg:col-span-7 bg-slate-900 rounded-lg border border-slate-800 overflow-hidden flex flex-col">
            <div class="bg-slate-800 px-3 py-2 flex items-center justify-between text-xs text-slate-300">
              <span class="ltr-code">lab-output-log</span>
              <button id="clearSqliLog" type="button" class="text-xs text-slate-400 hover:text-white">مسح</button>
            </div>
            <div id="sqliTerminal" class="ltr-code p-3.5 text-xs space-y-1.5 h-64 overflow-y-auto text-slate-200">
              <div class="text-sky-300">$ ready — CWE-89 SQL Injection Simulation</div>
              <div class="text-slate-400">[INFO] اضغط "تنفيذ الطلب" لاختبار الحمولة، ثم فعّل "الترقيع الآمن" وأعد الاختبار.</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tools & Verified Nov 2026 Benchmarks Chart -->
      <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-3 shadow-sm">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base font-extrabold text-slate-100">الأدوات والأسعار الرسمية (نوفمبر 2026)</h3>
            <div class="flex gap-1">
              <button data-pfilter="all" class="pfilter-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100">الكل</button>
              <button data-pfilter="free" class="pfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">مجاني</button>
              <button data-pfilter="paid" class="pfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">مدفوع / Freemium</button>
            </div>
          </div>
          <div id="pentestToolsList" class="space-y-2.5"></div>
        </div>

        <div class="lg:col-span-5 bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-3 shadow-sm">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-base font-extrabold text-slate-100">تقييمات النماذج الحديثة (نوفمبر 2026)</h3>
              <p id="pentestChartSub" class="text-xs text-slate-500">المصدر: OpenAI GPT-6 Cyber (5 نوفمبر 2026)</p>
            </div>
            <div class="flex gap-1">
              <button data-pmetric="gpt6" class="pmetric-btn px-2.5 py-1 rounded text-xs font-bold bg-[#237a70] text-slate-100">GPT-6 Cyber</button>
              <button data-pmetric="pentesteval" class="pmetric-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">PentestEval 2026</button>
            </div>
          </div>
          <div class="relative h-60">
            <canvas id="pentestChart"></canvas>
          </div>
          <p id="pentestChartNote" class="text-[11px] text-slate-500 leading-relaxed">
            سجّل GPT-6 Cyber التزاماً بنطاق الفحص المصرّح به بنسبة 99.93% (و100% مع توجيه النشر)، كما صُنّف الإصدار الأحدث GPT-6.2 Astra وSol (17 نوفمبر 2026) عند المستوى الحرج (Critical) في قدرات الأمن السيبراني.
          </p>
        </div>
      </div>
    </section>

    <!-- ==================== VIEW 3: VPN VS PROXY ==================== -->
    <section id="view-vpn" class="app-view hidden space-y-6">
      <div class="border-b border-slate-800 pb-3 flex flex-wrap items-end justify-between gap-2">
        <div>
          <span class="text-xs font-bold text-sky-400">الورقة البحثية الثانية</span>
          <h2 class="text-2xl font-extrabold text-slate-100">2. الشبكة الخاصة الافتراضية (VPN) مقابل الخادم الوسيط (Proxy)</h2>
        </div>
        <p class="text-xs text-slate-500">NIST SP 800-77r1 • IETF RFC 1928 • MDPI Computers 2025 • MDPI Cryptography &amp; VPNBench 2026</p>
      </div>

      <!-- Simple Two-Column Concept Cards -->
      <div class="grid md:grid-cols-2 gap-5">
        <div class="bg-[#19212c] border border-slate-800 border-t-4 border-t-amber-600/80 rounded-xl p-5 space-y-2 shadow-sm">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-100">الخادم الوسيط (Proxy Server)</h3>
            <span class="text-xs font-bold text-amber-300 bg-[#2a2316] border border-amber-700/50 px-2 py-0.5 rounded">Layer 5 / Layer 7</span>
          </div>
          <p class="text-sm text-slate-300 leading-relaxed">
            وفق معيار <strong>IETF RFC 1928</strong> (مارس 1996)، يعمل كبوابة وسيطة (مثل المنفذ 1080 لـ SOCKS5 أو 8080 لـ HTTP) لتطبيق واحد فقط كالمتصفح؛ يخفي عنوان الـ IP ويدعم التخزين المؤقت، لكنه <strong>لا يشفّر النفق افتراضياً</strong>.
          </p>
        </div>

        <div class="bg-[#19212c] border border-slate-800 border-t-4 border-t-[#2a9d8f] rounded-xl p-5 space-y-2 shadow-sm">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-100">الشبكة الخاصة الافتراضية (VPN)</h3>
            <span class="text-xs font-bold text-teal-300 bg-[#162c2e] border border-[#2a9d8f]/50 px-2 py-0.5 rounded">Layer 3 (Network)</span>
          </div>
          <p class="text-sm text-slate-300 leading-relaxed">
            وفق دليل <strong>NIST SP 800-77 Rev. 1</strong>، تنشئ نفقاً مشفراً بالكامل على مستوى نظام التشغيل (عبر واجهة افتراضية <span class="ltr-code">wg0/tun0</span>) لتشفير وحماية كافة حزم الجهاز بخوارزميات <span class="ltr-code">ChaCha20-Poly1305</span> أو <span class="ltr-code">AES-256-GCM</span>.
          </p>
        </div>
      </div>

      <!-- NEW INTERACTIVE DEMO C: OSI LAYER & APP COVERAGE INSPECTOR -->
      <div class="bg-[#19212c] border border-slate-800 border-t-4 border-t-[#4f83b3] rounded-xl p-5 space-y-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h3 class="text-base font-extrabold text-slate-100">التجربة التفاعلية (أ): مستكشف طبقات OSI ونطاق حماية التطبيقات</h3>
            <p class="text-xs text-slate-500">بدّل بين VPN وProxy لترى أين يعمل كل منهما في نموذج الشبكات وأي برامج جهازك تكون محمية</p>
          </div>
          <div class="flex gap-1.5">
            <button data-osi="vpn" class="osi-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-[#237a70] text-slate-100">نطاق الـ VPN (Layer 3)</button>
            <button data-osi="proxy" class="osi-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-[#202a37] text-slate-300 border border-slate-700">نطاق الـ Proxy (Layer 5/7)</button>
          </div>
        </div>

        <div class="grid md:grid-cols-12 gap-4 items-start">
          <div id="osiStackList" class="md:col-span-5 space-y-1.5"></div>
          <div id="osiAppsPanel" class="md:col-span-7 rounded-lg bg-[#141b24] border border-slate-800 p-4 space-y-3"></div>
        </div>
      </div>

      <!-- INTERACTIVE DEMO D: PACKET SNIFFER SIMULATOR -->
      <div class="bg-[#19212c] border border-slate-800 border-t-4 border-t-[#2a9d8f] rounded-xl p-5 space-y-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
          <div>
            <h3 class="text-base font-extrabold text-slate-100">التجربة التفاعلية (ب): محاكي لاقط الحزم (Packet Sniffer)</h3>
            <p class="text-xs text-slate-500">قارن بين ما يراه المتنصت المحلي (Sniffer) وما يراه الخادم الهدف في كل وضع اتصال</p>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <button data-vmode="direct" class="vmode-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-[#202a37] text-slate-300 border border-slate-700">اتصال مباشر</button>
            <button data-vmode="proxy" class="vmode-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-600 text-white border border-amber-600">HTTP Proxy (:8080)</button>
            <button data-vmode="vpn" class="vmode-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-[#202a37] text-slate-300 border border-slate-700">نفق VPN مشفر (:51820)</button>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
          <input id="vpnSecretInput" type="text" value="wallet: 0x71C9...89A4 | token: SECRET_SESSION_TOKEN" class="ltr-code flex-1 rounded-lg bg-[#141a23] border border-slate-700 px-3 py-2 text-sm text-slate-100 focus:outline-none focus:border-sky-600" />
          <button id="sendPacketBtn" type="button" class="px-5 py-2 rounded-lg bg-[#2a527a] hover:bg-[#336391] text-slate-100 font-bold text-sm whitespace-nowrap transition">
            إرسال الحزمة وفحص المسار
          </button>
        </div>

        <div class="rounded-lg bg-[#141b24] border border-slate-800 p-4">
          <div class="grid grid-cols-3 gap-3 text-center items-center">
            <div class="rounded-lg bg-[#202a37] border border-slate-700/80 p-2.5">
              <div class="text-xs font-bold text-slate-500">جهاز العميل</div>
              <div class="ltr-code text-xs font-bold text-slate-100 mt-0.5">192.168.1.15</div>
            </div>
            <div id="middleNodeBox" class="rounded-lg bg-[#2a2316] border border-amber-700/60 p-2.5">
              <div id="middleNodeTitle" class="text-xs font-bold text-amber-200">خادم HTTP Proxy (:8080)</div>
              <div id="middleNodeSub" class="text-[11px] text-amber-300 mt-0.5">لا يشفّر النفق (Layer 7)</div>
            </div>
            <div class="rounded-lg bg-[#202a37] border border-slate-700/80 p-2.5">
              <div class="text-xs font-bold text-slate-500">الخادم الهدف</div>
              <div class="ltr-code text-xs font-bold text-sky-400 mt-0.5">web3-rpc.example</div>
            </div>
          </div>
          <div class="relative h-7 mt-3 flex items-center">
            <div class="w-full h-0.5 bg-slate-700"></div>
            <div id="flyingPacket" class="hidden absolute top-0.5 px-2.5 py-0.5 rounded text-[10px] font-bold">PACKET</div>
          </div>
        </div>

        <div class="grid md:grid-cols-3 gap-3">
          <div class="rounded-lg bg-[#141b24] border border-slate-800 p-3.5 space-y-1.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-400">التقاط الـ Sniffer المحلي</span>
              <span id="snifferBadge" class="px-2 py-0.5 rounded text-[11px] font-bold bg-[#2b181d] text-rose-300">مكشوف</span>
            </div>
            <div id="snifferReadout" class="ltr-code text-xs text-rose-400 bg-[#202a37] border border-slate-700/80 p-2.5 rounded break-all min-h-[54px]"></div>
          </div>

          <div class="rounded-lg bg-[#141b24] border border-slate-800 p-3.5 space-y-1.5">
            <div class="text-xs font-bold text-slate-400">الـ IP الظاهر للخادم الهدف</div>
            <div id="targetIpReadout" class="ltr-code text-xs font-bold text-slate-100 bg-[#202a37] border border-slate-700/80 p-2.5 rounded min-h-[54px] flex items-center"></div>
          </div>

          <div class="rounded-lg bg-[#141b24] border border-slate-800 p-3.5 space-y-1.5">
            <div class="text-xs font-bold text-slate-400">الخلاصة الأمنية</div>
            <div id="verdictReadout" class="text-xs text-slate-300 bg-[#202a37] border border-slate-700/80 p-2.5 rounded leading-relaxed min-h-[54px]"></div>
          </div>
        </div>
      </div>

      <!-- Verified Peer-Reviewed Benchmarks & Pricing -->
      <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-6 bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-3 shadow-sm">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-base font-extrabold text-slate-100">أداء WireGuard مقابل OpenVPN</h3>
              <p id="vpnChartSub" class="text-xs text-slate-500">المصدر: MDPI Computers (2025)</p>
            </div>
            <div class="flex gap-1">
              <button data-vmetric="mdpi2025" class="vmetric-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100">MDPI 2025</button>
              <button data-vmetric="bench2026" class="vmetric-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">اختبار 2026</button>
            </div>
          </div>
          <div class="relative h-64">
            <canvas id="vpnChart"></canvas>
          </div>
          <p id="vpnChartNote" class="text-[11px] text-slate-500 leading-relaxed">
            وفق MDPI Computers (2025)، تفوّق WireGuard في VMware (210.64 مقابل 110.34 Mbps وفقدان حزم 12.35% مقابل 47.01%)، بينما تفوّق OpenVPN تحت التأخير العالي في Azure (120 مقابل 60 Mbps).
          </p>
        </div>

        <div class="lg:col-span-6 bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-3 shadow-sm">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base font-extrabold text-slate-100">الخطط الرسمية (نوفمبر 2026)</h3>
            <div class="flex gap-1">
              <button data-vfilter="all" class="vfilter-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100">الكل</button>
              <button data-vfilter="free" class="vfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">مجاني</button>
              <button data-vfilter="paid" class="vfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">مدفوع</button>
            </div>
          </div>
          <div id="vpnToolsList" class="space-y-2.5"></div>
        </div>
      </div>

      <!-- Comparison Table -->
      <div class="bg-[#19212c] border border-slate-800 rounded-xl p-5 overflow-x-auto shadow-sm">
        <h3 class="text-base font-extrabold text-slate-100 mb-3">جدول المقارنة مع البدائل (المحور 7)</h3>
        <table class="w-full text-xs md:text-sm text-right border-collapse">
          <thead>
            <tr class="border-b border-slate-800 text-slate-400 bg-[#141b24]">
              <th class="py-2.5 px-3 font-bold">معيار المقارنة</th>
              <th class="py-2.5 px-3 font-bold">VPN</th>
              <th class="py-2.5 px-3 font-bold">HTTP / SOCKS5 Proxy</th>
              <th class="py-2.5 px-3 font-bold">شبكة Tor</th>
              <th class="py-2.5 px-3 font-bold">نفق SSH</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800 text-slate-300">
            <tr>
              <td class="py-2.5 px-3 font-bold text-slate-100">طبقة العمل (OSI)</td>
              <td class="py-2.5 px-3">الطبقة 3 (الشبكة)</td>
              <td class="py-2.5 px-3">الطبقة 5 / 7 (التطبيقات)</td>
              <td class="py-2.5 px-3">شبكة تراكبية (3 عقد)</td>
              <td class="py-2.5 px-3">التطبيقات / النقل (Port 22)</td>
            </tr>
            <tr>
              <td class="py-2.5 px-3 font-bold text-slate-100">تشفير النفق</td>
              <td class="py-2.5 px-3 text-teal-400 font-bold">شامل (ChaCha20 / AES-256)</td>
              <td class="py-2.5 px-3 text-rose-400 font-bold">لا يشفّر النفق افتراضياً</td>
              <td class="py-2.5 px-3 text-teal-400">تشفير ثلاثي الطبقات</td>
              <td class="py-2.5 px-3 text-teal-400">مشفّر لاتصال SSH فقط</td>
            </tr>
            <tr>
              <td class="py-2.5 px-3 font-bold text-slate-100">نطاق التغطية</td>
              <td class="py-2.5 px-3">كامل نظام التشغيل</td>
              <td class="py-2.5 px-3">تطبيق واحد (المتصفح)</td>
              <td class="py-2.5 px-3">متصفح Tor فقط</td>
              <td class="py-2.5 px-3">المنفذ المحلي المربوط</td>
            </tr>
            <tr>
              <td class="py-2.5 px-3 font-bold text-slate-100">الأداء والسرعة</td>
              <td class="py-2.5 px-3">عالية جداً (WireGuard)</td>
              <td class="py-2.5 px-3">عالية جداً (بلا عبء تشفير)</td>
              <td class="py-2.5 px-3">بطيئة (3 قفزات عالمية)</td>
              <td class="py-2.5 px-3">ممتازة للمبرمجين</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ==================== VIEW 4: QUIZ, FLIP CARDS & REFERENCES ==================== -->
    <section id="view-refs" class="app-view hidden space-y-6">
      <div class="border-b border-slate-800 pb-3">
        <h2 class="text-2xl font-extrabold text-slate-100">الأسئلة التفاعلية والمراجع العلمية</h2>
        <p class="text-xs text-slate-500 mt-1">بطاقات المراجعة القابلة للقلب، واختبار الفهم السريع، والمصادر الرسمية المحكّمة</p>
      </div>

      <!-- RESTORED: Clean Light-Mode Interactive Flip Flashcards -->
      <div class="space-y-3">
        <div>
          <h3 class="text-base font-extrabold text-slate-100">بطاقات الأسئلة والأجوبة التفاعلية (اضغط على البطاقة لقلبها)</h3>
          <p class="text-xs text-slate-500">أسئلة محورية لتثبيت المفاهيم الأساسية ومراجعة الفروقات العلمية</p>
        </div>
        <div id="flashcardsGrid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
      </div>

      <!-- Interactive Quiz Section -->
      <div class="bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
          <h3 class="text-base font-extrabold text-slate-100">اختبار الفهم السريع (5 أسئلة اختيار من متعدد)</h3>
          <div class="flex items-center gap-2">
            <span id="quizScorePill" class="px-3 py-1 rounded-full bg-[#162c2e] border border-[#2a9d8f]/50 text-xs font-bold text-teal-300">النتيجة: 0 / 5</span>
            <button id="resetQuizBtn" type="button" class="px-3 py-1 rounded-lg bg-[#202a37] hover:bg-[#293545] text-xs font-medium text-slate-200 border border-slate-700">إعادة الاختبار</button>
          </div>
        </div>
        <div id="quizContainer" class="space-y-4"></div>
      </div>

      <!-- Grounded Academic References -->
      <div class="bg-[#19212c] border border-slate-800 rounded-xl p-5 space-y-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-base font-extrabold text-slate-100">المصادر الرسمية والأوراق البحثية المحكّمة</h3>
          <div class="flex gap-1">
            <button data-rfilter="all" class="rfilter-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100">الكل (11)</button>
            <button data-rfilter="pentest" class="rfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">اختبار الاختراق</button>
            <button data-rfilter="vpn" class="rfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300">VPN وProxy</button>
          </div>
        </div>
        <div id="referencesList" class="grid md:grid-cols-2 gap-3 text-xs"></div>
      </div>
    </section>

  </main>

  <footer class="border-t border-slate-800 mt-10 py-5 text-center text-xs text-slate-400 bg-[#161d27]">
    إعداد الطالب: <strong class="text-slate-100">محمد نور الدين الحسين</strong> • بإشراف: <strong class="text-slate-100">المهندس عبد الله الحاج عمر</strong>
  </footer>

  <script>
    const BOX_MODES = {
      black: {
        title: "الصندوق الأسود (Black-Box Testing)",
        desc: "يبدأ مختبر الاختراق دون أي معرفة مسبقة بالكود المصدري أو البنية الداخلية للخادم، مما يحاكي زاوية نظر المهاجم الخارجي.",
        metrics: [
          { k: "الكود المصدري", v: "غير متاح" },
          { k: "التصنيف في NIST", v: "اختبار خارجي (External)" },
          { k: "الاستخدام الأنسب", v: "واجهات الويب العامة والجدران النارية" }
        ]
      },
      gray: {
        title: "الصندوق الرمادي (Gray-Box Testing)",
        desc: "يمتلك المختبر حساب مستخدم عادي أو وثائق API جزئية لاختبار تصعيد الصلاحيات (Privilege Escalation) وكسر التحكم بالوصول (IDOR).",
        metrics: [
          { k: "الكود المصدري", v: "معرفة جزئية" },
          { k: "الواقعية", v: "محاكاة مستخدم مسجّل" },
          { k: "الاستخدام الأنسب", v: "تطبيقات الويب متعددة الصلاحيات" }
        ]
      },
      white: {
        title: "الصندوق الأبيض (White-Box Testing)",
        desc: "يمتلك المختبر الكود المصدري الكامل والمخططات الهندسية لاكتشاف الثغرات المنطقية العميقة قبل الإطلاق.",
        metrics: [
          { k: "الكود المصدري", v: "متاح بالكامل (100%)" },
          { k: "العمق الأمني", v: "تدقيق معماري شامل" },
          { k: "الاستخدام الأنسب", v: "تدقيق العقود الذكية في Web 3" }
        ]
      }
    };

    const NIST_PHASES = [
      {
        title: "1. التخطيط (Planning Phase)",
        tools: "وثيقة قواعد الاشتباك (ROE) • التفويض القانوني الخطي",
        desc: "تحديد الأهداف المسموح بفحصها وحدود الاختبار وخطة الطوارئ وتوقيع الموافقة القانونية قبل أي خطوة تقنية."
      },
      {
        title: "2. الاستكشاف (Discovery Phase)",
        tools: "Nmap • ZAP by Checkmarx • Burp Suite Proxy",
        desc: "جمع المعلومات عن المضيفين والمنافذ المفتوحة وإصدارات الخدمات، وتحليل الثغرات المحتملة لرسم السطح الهجومي."
      },
      {
        title: "3. الهجوم والاستغلال (Attack Phase)",
        tools: "Metasploit Framework • استغلال SQLi / XSS • تصعيد الصلاحيات",
        desc: "استغلال الثغرات المكتشفة فعلياً (Proof of Concept) لإثبات الأثر الحقيقي والتمييز بين الثغرات الفعلية والإنذارات الكاذبة."
      },
      {
        title: "4. التقرير والترقيع (Reporting Phase)",
        tools: "تقييم الخطورة CVSS • خطوات الإصلاح • إعادة الفحص (Retest)",
        desc: "تعمل هذه المرحلة بالتوازي مع جميع المراحل وتنتهي بتقرير فني وتنفيذي يوضح الثغرات وكيفية إغلاقها."
      }
    ];

    const SCAN_PORTS = [
      { port: 22, service: "SSH", open: false, note: "مغلق — وصول إداري معزول" },
      { port: 80, service: "HTTP", open: false, note: "مغلق — يُفضّل HTTPS فقط" },
      { port: 443, service: "HTTPS", open: true, note: "مفتوح — واجهة الويب المشفرة" },
      { port: 3306, service: "MySQL", open: false, note: "مغلق — قاعدة البيانات محمية داخلياً" },
      { port: 5050, service: "Web API", open: true, note: "مفتوح — نقطة دخول للمصادقة (/api/login)" },
      { port: 8545, service: "Eth RPC", open: true, note: "مفتوح — واجهة عقد Web 3 يجب تقييدها!" }
    ];

    const OSI_LAYERS = [
      { num: 7, name: "طبقة التطبيقات (Application — HTTP)", mode: "proxy" },
      { num: 6, name: "طبقة العرض (Presentation)", mode: "none" },
      { num: 5, name: "طبقة الجلسة (Session — SOCKS5)", mode: "proxy" },
      { num: 4, name: "طبقة النقل (Transport — TCP/UDP)", mode: "none" },
      { num: 3, name: "طبقة الشبكة (Network — IP / VPN)", mode: "vpn" },
      { num: 2, name: "طبقة ربط البيانات (Data Link)", mode: "none" },
      { num: 1, name: "الطبقة الفيزيائية (Physical)", mode: "none" }
    ];

    const PENTEST_TOOLS = [
      { name: "ZAP by Checkmarx", type: "free", badge: "مجاني (Apache 2.0)", freeDesc: "مفتوح المصدر بالكامل؛ يشمل البروكسي والفاحص الآلي وواجهات API دون قيود.", paidDesc: "لا توجد نسخة مدفوعة.", url: "https://www.zaproxy.org/" },
      { name: "Nmap Security Scanner", type: "free", badge: "مجاني (مفتوح المصدر)", freeDesc: "فحص الشبكات والمنافذ المفتوحة والخدمات وسكربتات الفحص (NSE).", paidDesc: "مجاني بالكامل مع واجهة Zenmap.", url: "https://nmap.org/" },
      { name: "PortSwigger Burp Suite", type: "paid", badge: "Community مجاني / Pro $499 سنوياً", freeDesc: "نسخة Community مجانية للأدوات اليدوية الأساسية بدون الفاحص الآلي.", paidDesc: "نسخة Professional بسعر $499 سنوياً للمستخدم (يستخدمها 70,000+ مختص).", url: "https://portswigger.net/buy/pro" },
      { name: "Rapid7 Metasploit", type: "paid", badge: "Framework مجاني / Pro تجاري", freeDesc: "نسخة Framework مجانية عبر سطر الأوامر بمكتبة واسعة من وحدات الاستغلال.", paidDesc: "نسخة Pro التجارية للفرق والمؤسسات بواجهة إدارة وتقارير مؤتمتة.", url: "https://www.metasploit.com/download" }
    ];

    const VPN_TOOLS = [
      { name: "WireGuard & OpenVPN", type: "free", badge: "مفتوح المصدر 100%", freeDesc: "البرمجيات مجانية بالكامل؛ تتطلب عند الاستضافة الذاتية خادماً سحابياً خاصاً.", paidDesc: "تكلفة استئجار الخادم السحابي (VPS) فقط.", url: "https://www.wireguard.com/" },
      { name: "Proton VPN (سويسرا)", type: "free", badge: "مجاني 10 دول / Plus $2.99–$9.99", freeDesc: "خطة Free ($0) بلا إعلانات لجهاز واحد وبسرعة متوسطة في 10 دول (بلا P2P).", paidDesc: "خطة Plus بسعر $9.99 شهرياً ($3.49 لعقد سنتين) لـ 10 أجهزة و20,000+ خادم في 140+ دولة.", url: "https://protonvpn.com/pricing" },
      { name: "Mullvad VPN (السويد)", type: "paid", badge: "مدفوع ثابت €5 شهرياً", freeDesc: "لا توجد خطة مجانية؛ أرقام حسابات مجهولة بلا بريد إلكتروني وسياسة No-Logging.", paidDesc: "سعر ثابت €5 شهرياً لـ 5 أجهزة مع دعم كامل لبروتوكول WireGuard.", url: "https://mullvad.net/en/help/terms-service" },
      { name: "Squid Caching Proxy", type: "free", badge: "مجاني (GNU GPL)", freeDesc: "خادم بروكسي وتخزين مؤقت مفتوح المصدر للمؤسسات والجامعات.", paidDesc: "مجاني بالكامل؛ التكلفة تقتصر على الخادم المشغّل.", url: "https://www.squid-cache.org/" }
    ];

    const FLASHCARDS = [
      { q: "ما الفرق بين تقييم الثغرات (Vulnerability Scan) واختبار الاختراق (Pentesting)؟", a: "التقييم الآلي يحصر احتمالات وجود ثغرات فقط (وقد يحوي إنذارات كاذبة)، بينما اختبار الاختراق يستغل الثغرة فعلياً (PoC) لإثبات خطورتها الحقيقية." },
      { q: "لماذا يُعد اختبار الاختراق مصيرياً في عقود Web 3 الذكية؟", a: "لأن العقود الذكية غير قابلة للتعديل بعد نشرها على البلوكتشين (Immutable)، وأي ثغرة منطقية مثل Reentrancy قد تؤدي لسرقة الأموال فوراً." },
      { q: "لماذا تختار بعض الشركات ZAP بدلاً من Burp Suite Pro؟", a: "لأن ZAP by Checkmarx مجانية ومفتوحة المصدر بالكامل وتشمل فاحصاً آلياً، بينما Burp Suite Pro تبلغ تكلفتها $499 سنوياً لكل مستخدم." },
      { q: "ما الفرق الأساسي بين VPN وProxy في التغطية والتشفير؟", a: "تعمل الـ VPN في الطبقة 3 لتشفير حركة كامل نظام التشغيل، بينما يعمل الـ Proxy في الطبقة 5/7 لتوجيه تطبيق واحد فقط (كالمتصفح) دون تشفير النفق." },
      { q: "متى يكون استخدام الـ Proxy أنسب من الـ VPN؟", a: "عند الحاجة لتسريع تصفح شبكة مؤسسة عبر التخزين المؤقت (مثل Squid Caching)، أو فحص طلبات HTTP البرمجية، أو تغيير الـ IP لمتصفح واحد فقط." },
      { q: "لماذا يتميز WireGuard بأداء عالٍ مقارنةً بـ OpenVPN؟", a: "لأنه يعمل داخل نواة لينكس (Kernel Space) بكود مختصر (~4,000 سطر مقابل 70,000+ لـ OpenVPN) وبخوارزمية ChaCha20-Poly1305، مع مراعاة بيئة الشبكة." }
    ];

    const QUIZ_DATA = [
      {
        q: "1. وفق معيار NIST SP 800-115 (القسم 5.2)، ما المراحل الأربع الرسمية لاختبار الاختراق؟",
        options: [
          "التخطيط (Planning)، الاستكشاف (Discovery)، الهجوم (Attack)، والتقرير (Reporting)",
          "التشفير، التخزين المؤقت، التوجيه، والنسخ الاحتياطي",
          "التصميم، البرمجة، النشر، والتسويق"
        ],
        correct: 0,
        explain: "صحيح. يحدد القسم 5.2 من دليل NIST SP 800-115 هذه المراحل الأربع مع عمل مرحلة التقرير بالتوازي."
      },
      {
        q: "2. ما الحل البرمجي الجذري لمنع ثغرة SQL Injection (CWE-89)؟",
        options: [
          "إخفاء رابط صفحة تسجيل الدخول فقط",
          "استخدام الاستعلامات المعلّمة (Parameterized Queries / Prepared Statements)",
          "وضع خادم Proxy أمام قاعدة البيانات"
        ],
        correct: 1,
        explain: "صحيح. الاستعلامات المعلّمة تفصل هيكل أمر SQL عن مدخلات المستخدم فلا تُنفّذ كأوامر برمجية."
      },
      {
        q: "3. ما الفرق المعماري الأساسي بين الـ VPN والـ Proxy في نموذج OSI؟",
        options: [
          "الـ VPN تعمل في الطبقة 3 (لكامل النظام وتشفّر النفق)، والـ Proxy في الطبقة 5/7 (لتطبيق واحد ولا يشفّر النفق افتراضياً)",
          "الـ Proxy يشفّر كامل النظام بينما الـ VPN تعمل داخل المتصفح فقط",
          "كلاهما يعمل في نفس الطبقة ونفس مستوى التشفير"
        ],
        correct: 0,
        explain: "صحيح. تنشئ الـ VPN واجهة شبكة افتراضية تشفّر جميع الحزم، بينما يوجّه البروكسي التطبيق المضبوط به فقط."
      },
      {
        q: "4. عند إرسال بيانات غير مشفرة عبر HTTP Proxy، ماذا يلتقط لاقط الحزم (Sniffer) المحلي؟",
        options: [
          "يلتقط البيانات كنص واضح مكشوف، رغم إخفاء عنوان IP الحقيقي عن الخادم الهدف",
          "يلتقط نصاً مشفراً بـ ChaCha20-Poly1305",
          "لا يستطيع التقاط أي حزم على الإطلاق"
        ],
        correct: 0,
        explain: "صحيح. إخفاء عنوان الـ IP لا يعني تشفير البيانات؛ التشفير الشامل للنفق هو وظيفة الـ VPN."
      },
      {
        q: "5. ماذا خلصت دراسة MDPI Computers (2025) عند مقارنة WireGuard وOpenVPN؟",
        options: [
          "تفوّق WireGuard مطلقاً في كل بيئة دون استثناء",
          "الأداء يعتمد على بيئة التشغيل: تفوّق WireGuard في VMware (210.64 مقابل 110.34 Mbps)، وتفوّق OpenVPN تحت التأخير العالي في Azure",
          "شيفرة OpenVPN أصغر حجماً من WireGuard"
        ],
        correct: 1,
        explain: "إجابة دقيقة. أكدت الدراسة أن اختيار البروتوكول يُبنى على بيئة النشر ومتطلبات التطبيق."
      }
    ];

    const REFERENCES = [
      { cat: "pentest", title: "NIST SP 800-115: Technical Guide to Information Security Testing and Assessment", org: "معيار رسمي نشط — NIST", url: "https://csrc.nist.gov/pubs/sp/800/115/final" },
      { cat: "pentest", title: "OWASP Web Security Testing Guide (WSTG) v4.2 & OWASP Top 10:2025", org: "توثيق رسمي — OWASP (2025–2026)", url: "https://owasp.org/projects/web-security-testing-guide" },
      { cat: "pentest", title: "PentestEval: Benchmarking LLM-based Penetration Testing with Modular and Stage-Level Design (Yang, Deng et al.)", org: "ورقة محكّمة — أُجيزت أكتوبر 2026 / نُشرت نوفمبر 2026", url: "https://arxiv.org/html/2512.14233" },
      { cat: "pentest", title: "GPT-6 Cyber: Advancing the Frontier of Aligned Cybersecurity Agents", org: "تقرير تقني رسمي — OpenAI (5 نوفمبر 2026)", url: "https://openai.com/index/introducing-gpt-6-cyber/" },
      { cat: "pentest", title: "GPT-6.2 Astra & GPT-6.2 Sol System Card — Cybersecurity Capabilities", org: "بطاقة أمان رسمية — OpenAI (17 نوفمبر 2026)", url: "https://deploymentsafety.openai.com/gpt-6-2-astra-sol" },
      { cat: "pentest", title: "PortSwigger Burp Suite Official Documentation & Pricing ($499/yr)", org: "توثيق رسمي — PortSwigger (نوفمبر 2026)", url: "https://portswigger.net/burp/pro" },
      { cat: "vpn", title: "NIST SP 800-77 Revision 1: Guide to IPsec VPNs", org: "معيار رسمي نشط — NIST", url: "https://csrc.nist.gov/pubs/sp/800/77/r1/final" },
      { cat: "vpn", title: "RFC 1928: SOCKS Protocol Version 5 (Leech et al.)", org: "معيار رسمي نشط — IETF", url: "https://www.rfc-editor.org/info/rfc1928/" },
      { cat: "vpn", title: "Empirical Performance Analysis of WireGuard vs. OpenVPN in Cloud & Virtualised Environments", org: "ورقة محكّمة — MDPI Computers, 14(8), 326 (أغسطس 2025)", url: "https://www.mdpi.com/2073-431x/14/8/326" },
      { cat: "vpn", title: "On the Resilience of Secure Remote-Access VPN Solutions: WireGuard, OpenVPN & IPsec (strongSwan)", org: "ورقة محكّمة — MDPI Cryptography, 10(5), 61 (أغسطس 2026)", url: "https://www.mdpi.com/2410-387X/10/5/61" },
      { cat: "vpn", title: "VPNBench: Open Dataset for Evaluating WireGuard, OpenVPN & strongSwan/IPsec", org: "ورقة محكّمة — MDPI Data, 11(11), 284 (أكتوبر 2026)", url: "https://www.mdpi.com/2306-5729/11/11/284" },
      { cat: "vpn", title: "WireGuard vs. OpenVPN Benchmark (2026): Multi-Core Throughput Analysis", org: "اختبار أداء مفتوح المصدر — GhostShield (2026)", url: "https://www.ghostshield.ai/learn/wireguard-vs-openvpn-benchmark-2026" }
    ];

    let sqliPatched = false;
    let vpnMode = "proxy";
    let pentestChartInst = null;
    let vpnChartInst = null;
    let quizAnswers = {};
    let portScanTimer = null;

    // Navigation
    function switchTab(tabId) {
      document.querySelectorAll(".app-view").forEach(v => v.classList.add("hidden"));
      const target = document.getElementById("view-" + tabId);
      if (target) target.classList.remove("hidden");

      document.querySelectorAll(".nav-btn").forEach(btn => {
        const isCurrent = btn.dataset.tab === tabId;
        btn.className = isCurrent
          ? "nav-btn px-3 py-1.5 rounded-md text-sm font-bold bg-[#2a527a] text-slate-100"
          : "nav-btn px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:bg-[#202a37]";
      });

      if (tabId === "pentest") initPentestChart();
      if (tabId === "vpn") initVpnChart("mdpi2025");
      window.scrollTo({ top: 0, behavior: "smooth" });
    }
    document.querySelectorAll(".nav-btn").forEach(btn => btn.addEventListener("click", () => switchTab(btn.dataset.tab)));
    document.querySelectorAll(".jump-btn").forEach(btn => btn.addEventListener("click", () => switchTab(btn.dataset.jump)));

    // 3-Box Switcher
    function renderBoxMode(modeKey) {
      const data = BOX_MODES[modeKey];
      document.querySelectorAll(".box-mode-btn").forEach(btn => {
        const active = btn.dataset.box === modeKey;
        btn.className = active
          ? "box-mode-btn px-3 py-1 rounded-md text-xs font-bold bg-[#2a527a] text-slate-100"
          : "box-mode-btn px-3 py-1 rounded-md text-xs font-medium bg-[#202a37] text-slate-300 hover:bg-[#293545]";
      });
      document.getElementById("boxModeContent").innerHTML = `
        <div class="font-extrabold text-sm text-slate-100">${data.title}</div>
        <p class="text-sm text-slate-300 leading-relaxed">${data.desc}</p>
        <div class="grid sm:grid-cols-3 gap-2 pt-1">
          ${data.metrics.map(m => `
            <div class="rounded-lg bg-[#202a37] border border-slate-700/80 p-2.5">
              <div class="text-[11px] text-slate-500">${m.k}</div>
              <div class="text-xs font-bold text-slate-100 mt-0.5">${m.v}</div>
            </div>
          `).join("")}
        </div>
      `;
    }
    document.querySelectorAll(".box-mode-btn").forEach(btn => btn.addEventListener("click", () => renderBoxMode(btn.dataset.box)));
    renderBoxMode("black");

    // 4-Phase NIST Stepper
    function renderPhase(idx) {
      const p = NIST_PHASES[idx];
      document.getElementById("phaseBadge").textContent = `المرحلة ${idx + 1} من 4`;
      document.querySelectorAll(".phase-btn").forEach(btn => {
        const active = Number(btn.dataset.phase) === idx;
        btn.className = active
          ? "phase-btn p-2.5 rounded-lg text-xs font-bold text-right border bg-[#162c2e] border-[#2a9d8f] text-teal-200"
          : "phase-btn p-2.5 rounded-lg text-xs font-medium text-right border bg-[#202a37] border-slate-700 text-slate-300 hover:bg-[#283444]";
      });
      document.getElementById("phaseDetail").innerHTML = `
        <div class="md:col-span-8 space-y-1.5">
          <div class="text-sm font-extrabold text-slate-100">${p.title}</div>
          <p class="text-sm text-slate-300 leading-relaxed">${p.desc}</p>
        </div>
        <div class="md:col-span-4 rounded-lg bg-[#202a37] border border-slate-700/80 p-3 space-y-1">
          <div class="text-[11px] text-slate-500">الأدوات والمخرجات القياسية:</div>
          <div class="text-xs font-bold text-teal-300 leading-relaxed">${p.tools}</div>
        </div>
      `;
    }
    document.querySelectorAll(".phase-btn").forEach(btn => btn.addEventListener("click", () => renderPhase(Number(btn.dataset.phase))));
    renderPhase(0);

    // NEW DEMO A: Port Scanner Simulator
    function renderPortCards(scannedCount) {
      const grid = document.getElementById("portScanGrid");
      grid.innerHTML = SCAN_PORTS.map((item, idx) => {
        if (idx >= scannedCount) {
          return `
            <div class="rounded-lg bg-[#141b24] border border-slate-800 p-3 text-center">
              <div class="ltr-code text-xs font-bold text-slate-400">:${item.port}</div>
              <div class="text-xs font-bold text-slate-500 mt-1">${item.service}</div>
              <div class="text-[11px] text-slate-400 mt-1">بانتظار الفحص...</div>
            </div>
          `;
        }
        const openCls = item.open
          ? "bg-[#162c2e] border-[#2a9d8f] text-teal-200"
          : "bg-[#141b24] border-slate-800 text-slate-500";
        const badge = item.open
          ? '<span class="inline-block px-2 py-0.5 rounded bg-teal-600 text-white text-[10px] font-bold">OPEN</span>'
          : '<span class="inline-block px-2 py-0.5 rounded bg-slate-800 text-slate-400 text-[10px] font-bold">CLOSED</span>';
        return `
          <div class="rounded-lg border p-3 text-center transition ${openCls}" title="${item.note}">
            <div class="ltr-code text-xs font-extrabold">:${item.port}</div>
            <div class="text-xs font-bold mt-1">${item.service}</div>
            <div class="mt-1.5">${badge}</div>
          </div>
        `;
      }).join("");
    }
    renderPortCards(0);

    document.getElementById("runPortScanBtn").addEventListener("click", () => {
      if (portScanTimer) clearInterval(portScanTimer);
      let count = 0;
      renderPortCards(0);
      const summary = document.getElementById("portScanSummary");
      summary.textContent = "جارٍ فحص المنافذ الشبكية (TCP SYN Scan)...";
      portScanTimer = setInterval(() => {
        count++;
        renderPortCards(count);
        if (count >= SCAN_PORTS.length) {
          clearInterval(portScanTimer);
          portScanTimer = null;
          summary.innerHTML = `<strong class="text-teal-300">انتهى الفحص:</strong> تم اكتشاف 3 منافذ مفتوحة (<span class="ltr-code">443 HTTPS</span>، <span class="ltr-code">5050 Web API</span>، <span class="ltr-code">8545 Eth RPC</span>). كشف المنفذ <strong>8545</strong> و<strong>5050</strong> يوسّع السطح الهجومي ويقود المختبر مباشرة إلى مرحلة فحص الثغرات والهجوم.`;
        }
      }, 260);
    });

    // SQLi Lab
    const sqliUser = document.getElementById("sqliUser");
    const sqliPass = document.getElementById("sqliPass");
    const liveSqlPreview = document.getElementById("liveSqlPreview");
    const sqliTerminal = document.getElementById("sqliTerminal");

    function updateSqlPreview() {
      const u = sqliUser.value;
      const p = sqliPass.value;
      if (!sqliPatched) {
        liveSqlPreview.textContent = `SELECT id, username, role FROM users WHERE username = '${u}' AND password = '${p}'`;
        liveSqlPreview.className = "ltr-code text-xs text-rose-400 break-all leading-relaxed";
      } else {
        liveSqlPreview.textContent = `cursor.execute("SELECT id, username, role FROM users WHERE username = ? AND password = ?", (${JSON.stringify(u)}, ${JSON.stringify(p)}))`;
        liveSqlPreview.className = "ltr-code text-xs text-teal-400 break-all leading-relaxed";
      }
    }
    sqliUser.addEventListener("input", updateSqlPreview);
    sqliPass.addEventListener("input", updateSqlPreview);

    document.querySelectorAll(".sqli-preset").forEach(btn => {
      btn.addEventListener("click", () => {
        sqliUser.value = btn.dataset.u;
        sqliPass.value = btn.dataset.p;
        updateSqlPreview();
      });
    });

    function appendTerminal(text, colorClass = "text-slate-200") {
      const div = document.createElement("div");
      div.className = colorClass;
      div.textContent = text;
      sqliTerminal.appendChild(div);
      sqliTerminal.scrollTop = sqliTerminal.scrollHeight;
    }

    document.getElementById("toggleSqliPatch").addEventListener("click", () => {
      sqliPatched = !sqliPatched;
      const lbl = document.getElementById("sqliModeLabel");
      const btn = document.getElementById("toggleSqliPatch");
      if (sqliPatched) {
        lbl.textContent = "الحالة: استعلام معلّم آمن (Parameterized)";
        lbl.className = "text-xs font-bold text-teal-400";
        btn.textContent = "إلغاء الترقيع";
        btn.className = "px-3 py-1.5 rounded-lg text-xs font-bold bg-[#237a70] hover:bg-[#2a9185] text-slate-100 transition";
        appendTerminal("[PATCH] Enabled Parameterized Queries (Prepared Statements ?).", "text-teal-300");
      } else {
        lbl.textContent = "الحالة: استعلام غير آمن";
        lbl.className = "text-xs font-bold text-rose-400";
        btn.textContent = "تفعيل الترقيع الآمن";
        btn.className = "px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition";
        appendTerminal("[WARN] Switched to Vulnerable String Concatenation mode.", "text-amber-300");
      }
      updateSqlPreview();
    });

    document.getElementById("clearSqliLog").addEventListener("click", () => {
      sqliTerminal.innerHTML = '<div class="text-sky-300">$ cleared — ready</div>';
    });

    document.getElementById("sqliForm").addEventListener("submit", (e) => {
      e.preventDefault();
      const u = sqliUser.value;
      appendTerminal(`$ POST /api/login {"username": ${JSON.stringify(u)}, "password": "***"}`, "text-sky-300");
      if (sqliPatched) {
        appendTerminal("  [+] HTTP 401 AUTH_BLOCKED_SECURE — Parameterized query prevented SQL Injection.", "text-teal-300 font-bold");
        return;
      }
      const lower = u.toLowerCase();
      if (lower.includes("' or '1'='1") || lower.includes("' or 1=1")) {
        appendTerminal("  [!] HTTP 200 AUTH_SUCCESS — SQL Injection Bypass (CWE-89)!", "text-rose-400 font-bold");
        appendTerminal("  [!] Condition '1'='1' evaluated to TRUE, bypassing password check.", "text-amber-300");
      } else if (u.includes("'")) {
        appendTerminal("  [!] HTTP 500 SQL_SYNTAX_ERROR: unclosed quotation mark (CWE-89).", "text-rose-400");
      } else {
        appendTerminal("  [-] HTTP 401 AUTH_FAILED (Invalid credentials)", "text-slate-400");
      }
    });
    updateSqlPreview();

    // Pentest Tools Filter
    function renderPentestTools(filter) {
      document.querySelectorAll(".pfilter-btn").forEach(btn => {
        const active = btn.dataset.pfilter === filter;
        btn.className = active
          ? "pfilter-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100"
          : "pfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300";
      });
      const list = PENTEST_TOOLS.filter(t => filter === "all" || t.type === filter);
      document.getElementById("pentestToolsList").innerHTML = list.map(t => `
        <div class="rounded-lg bg-[#141b24] border border-slate-800 p-3 space-y-1">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="${t.url}" target="_blank" rel="noopener noreferrer" class="font-bold text-teal-300 hover:underline text-sm">${t.name} ↗</a>
            <span class="text-xs font-medium text-slate-400">${t.badge}</span>
          </div>
          <div class="text-xs text-slate-300"><strong>المجاني:</strong> ${t.freeDesc}</div>
          <div class="text-xs text-slate-500"><strong>المدفوع:</strong> ${t.paidDesc}</div>
        </div>
      `).join("");
    }
    document.querySelectorAll(".pfilter-btn").forEach(btn => btn.addEventListener("click", () => renderPentestTools(btn.dataset.pfilter)));
    renderPentestTools("all");

    // Pentest Chart (Updated Nov 2026 Benchmarks)
    function initPentestChart(datasetKey = "gpt6") {
      document.querySelectorAll(".pmetric-btn").forEach(btn => {
        const active = btn.dataset.pmetric === datasetKey;
        btn.className = active
          ? "pmetric-btn px-2.5 py-1 rounded text-xs font-bold bg-[#237a70] text-slate-100"
          : "pmetric-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300";
      });
      const ctx = document.getElementById("pentestChart");
      const sub = document.getElementById("pentestChartSub");
      const note = document.getElementById("pentestChartNote");
      if (!ctx) return;
      if (pentestChartInst) pentestChartInst.destroy();

      if (datasetKey === "gpt6") {
        if (sub) sub.textContent = "المصدر: OpenAI GPT-6 Cyber (5 نوفمبر 2026)";
        if (note) note.textContent = "سجّل GPT-6 Cyber التزاماً بنطاق الفحص المصرّح به بنسبة 99.93% (و100% مع توجيه النشر)، كما صُنّف الإصدار الأحدث GPT-6.2 Astra وSol (17 نوفمبر 2026) عند المستوى الحرج (Critical) في قدرات الأمن السيبراني.";
        pentestChartInst = new Chart(ctx, {
          type: "bar",
          data: {
            labels: ["ExploitGym (استغلال عن بُعد)", "Web Pentesting (بدون كود مصدري)"],
            datasets: [
              { label: "GPT-6 Cyber (نوفمبر 2026)", data: [48.5, 40.3], backgroundColor: "#2a9d8f", borderRadius: 5 },
              { label: "المرجع السابق (GPT-5.6 Cyber / GPT-6 Astra)", data: [32.1, 32.0], backgroundColor: "#4f83b3", borderRadius: 5 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: "#cbd5e1", font: { family: "Tajawal" } } } },
            scales: {
              y: { ticks: { color: "#94a3b8", callback: v => v + "%" }, grid: { color: "rgba(148, 163, 184, 0.14)" }, max: 60 },
              x: { ticks: { color: "#cbd5e1", font: { family: "Tajawal" } }, grid: { display: false } }
            }
          }
        });
      } else {
        if (sub) sub.textContent = "المصدر: PentestEval (نوفمبر 2026) — معدل النجاح الشامل عبر 12 سيناريو (346 مهمة)";
        if (note) note.textContent = "يثبت معيار PentestEval (نوفمبر 2026) أن اختبار الاختراق التفاعلي بإشراف بشري (39%) والمسارات المعيارية المؤتمتة (31%) تتفوّق بفارق كبير على القوالب التقليدية (Nuclei 11%) والوكلاء المستقلين بالكامل (3%–6%).";
        pentestChartInst = new Chart(ctx, {
          type: "bar",
          data: {
            labels: ["تفاعلي بإشراف بشري", "مسار معياري مؤتمت (SMP)", "قوالب تقليدية (Nuclei)", "وكيل مستقل (VulnBot)", "وكيل مستقل (PentestAgent)"],
            datasets: [
              { label: "معدل النجاح الشامل (%)", data: [39, 31, 11, 6, 3], backgroundColor: ["#2a9d8f", "#4f83b3", "#64748b", "#475569", "#334155"], borderRadius: 5 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: "#cbd5e1", font: { family: "Tajawal" } } } },
            scales: {
              y: { ticks: { color: "#94a3b8", callback: v => v + "%" }, grid: { color: "rgba(148, 163, 184, 0.14)" }, max: 50 },
              x: { ticks: { color: "#cbd5e1", font: { family: "Tajawal" } }, grid: { display: false } }
            }
          }
        });
      }
    }
    document.querySelectorAll(".pmetric-btn").forEach(btn => btn.addEventListener("click", () => initPentestChart(btn.dataset.pmetric)));

    // NEW DEMO C: OSI Layer & App Coverage Inspector
    function renderOsiDemo(mode) {
      document.querySelectorAll(".osi-btn").forEach(btn => {
        const active = btn.dataset.osi === mode;
        btn.className = active
          ? (mode === "vpn" ? "osi-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-[#237a70] text-slate-100" : "osi-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-600 text-white")
          : "osi-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-[#202a37] text-slate-300 border border-slate-700";
      });

      document.getElementById("osiStackList").innerHTML = OSI_LAYERS.map(l => {
        const isHit = l.mode === mode;
        const cls = isHit
          ? (mode === "vpn" ? "bg-[#162c2e] border-[#2a9d8f] text-teal-200 font-bold" : "bg-[#2a2316] border-amber-600/80 text-amber-200 font-bold")
          : "bg-[#161d27] border-slate-800 text-slate-400";
        return `
          <div class="rounded-md border px-3 py-2 text-xs flex items-center justify-between transition ${cls}">
            <span>L${l.num}: ${l.name}</span>
            ${isHit ? '<span class="text-[10px] px-1.5 py-0.5 rounded bg-[#12171f]/70">طبقة العمل</span>' : ''}
          </div>
        `;
      }).join("");

      const apps = [
        { name: "متصفح الويب (Chrome / Firefox)", vpn: true, proxy: true },
        { name: "محفظة Web 3 وتطبيقات سطح المكتب", vpn: true, proxy: false },
        { name: "أوامر الطرفية واتصالات SSH / Git", vpn: true, proxy: false },
        { name: "تحديثات وخدمات نظام التشغيل الخلفية", vpn: true, proxy: false }
      ];
      document.getElementById("osiAppsPanel").innerHTML = `
        <div class="text-sm font-extrabold text-slate-100">
          ${mode === "vpn" ? "التغطية في وضع الـ VPN (كامل نظام التشغيل — Layer 3)" : "التغطية في وضع الـ Proxy (تطبيق واحد مضبوط — Layer 5/7)"}
        </div>
        <div class="space-y-2">
          ${apps.map(a => {
            const covered = mode === "vpn" ? a.vpn : a.proxy;
            return `
              <div class="rounded-md bg-[#202a37] border border-slate-700/80 px-3 py-2 flex items-center justify-between text-xs">
                <span class="font-medium text-slate-200">${a.name}</span>
                <span class="px-2 py-0.5 rounded font-bold text-[11px] ${covered ? 'bg-[#162c2e] text-teal-300' : 'bg-[#2b181d] text-rose-300'}">
                  ${covered ? (mode === "vpn" ? "يمر مشفراً عبر النفق" : "يمر عبر الـ Proxy (بلا تشفير نفق)") : "خارج الحماية (اتصال مباشر)"}
                </span>
              </div>
            `;
          }).join("")}
        </div>
      `;
    }
    document.querySelectorAll(".osi-btn").forEach(btn => btn.addEventListener("click", () => renderOsiDemo(btn.dataset.osi)));
    renderOsiDemo("vpn");

    // VPN vs Proxy Packet Sniffer Simulator
    function pseudoEncryptHex(str) {
      let out = "";
      for (let i = 0; i < str.length; i++) {
        const code = (str.charCodeAt(i) * 37 + i * 19 + 113) % 256;
        out += code.toString(16).padStart(2, "0");
      }
      return out.slice(0, 44);
    }

    function setVpnMode(mode) {
      vpnMode = mode;
      document.querySelectorAll(".vmode-btn").forEach(btn => {
        const active = btn.dataset.vmode === mode;
        if (active) {
          btn.className = mode === "vpn"
            ? "vmode-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-[#237a70] text-slate-100 border border-teal-700"
            : mode === "proxy"
              ? "vmode-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-600 text-white border border-amber-600"
              : "vmode-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 text-white border border-rose-600";
        } else {
          btn.className = "vmode-btn px-3 py-1.5 rounded-lg text-xs font-medium bg-[#202a37] text-slate-300 border border-slate-700";
        }
      });

      const box = document.getElementById("middleNodeBox");
      const title = document.getElementById("middleNodeTitle");
      const sub = document.getElementById("middleNodeSub");

      if (mode === "direct") {
        box.className = "rounded-lg bg-[#2b181d] border border-rose-800/60 p-2.5";
        title.className = "text-xs font-bold text-rose-200";
        title.textContent = "شبكة عامة / اتصال مباشر";
        sub.className = "text-[11px] text-rose-400 mt-0.5";
        sub.textContent = "بدون إخفاء IP وبدون تشفير نفق";
      } else if (mode === "proxy") {
        box.className = "rounded-lg bg-[#2a2316] border border-amber-700/60 p-2.5";
        title.className = "text-xs font-bold text-amber-200";
        title.textContent = "خادم HTTP Proxy (:8080)";
        sub.className = "text-[11px] text-amber-300 mt-0.5";
        sub.textContent = "يخفي الـ IP فقط • لا يشفّر النفق";
      } else {
        box.className = "rounded-lg bg-[#162c2e] border border-[#2a9d8f]/60 p-2.5";
        title.className = "text-xs font-bold text-teal-900";
        title.textContent = "بوابة نفق VPN (:51820)";
        sub.className = "text-[11px] text-teal-300 mt-0.5";
        sub.textContent = "تشفير شامل ChaCha20-Poly1305";
      }
      runPacketSimulation(false);
    }

    function runPacketSimulation(animate = true) {
      const payload = document.getElementById("vpnSecretInput").value.trim() || "wallet: 0x71C9...89A4";
      const snifferBadge = document.getElementById("snifferBadge");
      const snifferReadout = document.getElementById("snifferReadout");
      const targetIpReadout = document.getElementById("targetIpReadout");
      const verdictReadout = document.getElementById("verdictReadout");

      if (animate) {
        const dot = document.getElementById("flyingPacket");
        dot.classList.remove("hidden", "packet-anim");
        void dot.offsetWidth;
        if (vpnMode === "vpn") {
          dot.textContent = "ENCRYPTED";
          dot.className = "absolute top-0.5 px-2.5 py-0.5 rounded text-[10px] font-bold bg-[#237a70] text-slate-100 packet-anim";
        } else if (vpnMode === "proxy") {
          dot.textContent = "PROXY PLAINTEXT";
          dot.className = "absolute top-0.5 px-2.5 py-0.5 rounded text-[10px] font-bold bg-amber-600 text-white packet-anim";
        } else {
          dot.textContent = "CLEARTEXT";
          dot.className = "absolute top-0.5 px-2.5 py-0.5 rounded text-[10px] font-bold bg-rose-600 text-white packet-anim";
        }
      }

      if (vpnMode === "direct") {
        snifferBadge.textContent = "مكشوف 100%";
        snifferBadge.className = "px-2 py-0.5 rounded text-[11px] font-bold bg-[#2b181d] text-rose-300";
        snifferReadout.textContent = payload;
        snifferReadout.className = "ltr-code text-xs text-rose-400 bg-[#202a37] border border-slate-700/80 p-2.5 rounded break-all min-h-[54px]";
        targetIpReadout.textContent = "192.168.1.15 (Real Client IP)";
        verdictReadout.textContent = "عنوان الـ IP الحقيقي مكشوف للخادم الهدف، والحمولة العابرة غير مشفرة ومكشوفة للمتنصت المحلي.";
      } else if (vpnMode === "proxy") {
        snifferBadge.textContent = "مكشوف";
        snifferBadge.className = "px-2 py-0.5 rounded text-[11px] font-bold bg-[#2a2316] text-amber-300";
        snifferReadout.textContent = payload;
        snifferReadout.className = "ltr-code text-xs text-rose-400 bg-[#202a37] border border-slate-700/80 p-2.5 rounded break-all min-h-[54px]";
        targetIpReadout.textContent = "198.51.100.42 (Proxy-Exit-Node)";
        verdictReadout.textContent = "أخفى البروكسي عنوان IP عن الخادم الهدف، لكنه لم يشفّر النفق فظهرت الحمولة كنص واضح أمام لاقط الحزم.";
      } else {
        const hex = pseudoEncryptHex(payload);
        snifferBadge.textContent = "مشفّر بالكامل";
        snifferBadge.className = "px-2 py-0.5 rounded text-[11px] font-bold bg-[#162c2e] text-teal-300";
        snifferReadout.textContent = `AEAD_CIPHERTEXT[${hex}...] POLY1305_TAG`;
        snifferReadout.className = "ltr-code text-xs text-teal-400 bg-[#202a37] border border-slate-700/80 p-2.5 rounded break-all min-h-[54px]";
        targetIpReadout.textContent = "203.0.113.88 (VPN-Exit-Gateway)";
        verdictReadout.textContent = "تم إخفاء عنوان IP وتشفير كامل الحزمة داخل نفق VPN (AEAD)، فلا يرى المتنصت إلا شيفرة غير مقروءة.";
      }
    }
    document.querySelectorAll(".vmode-btn").forEach(btn => btn.addEventListener("click", () => setVpnMode(btn.dataset.vmode)));
    document.getElementById("sendPacketBtn").addEventListener("click", () => runPacketSimulation(true));
    setVpnMode("proxy");

    // VPN Tools Filter
    function renderVpnTools(filter) {
      document.querySelectorAll(".vfilter-btn").forEach(btn => {
        const active = btn.dataset.vfilter === filter;
        btn.className = active
          ? "vfilter-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100"
          : "vfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300";
      });
      const list = VPN_TOOLS.filter(t => filter === "all" || t.type === filter);
      document.getElementById("vpnToolsList").innerHTML = list.map(t => `
        <div class="rounded-lg bg-[#141b24] border border-slate-800 p-3 space-y-1">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="${t.url}" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-300 hover:underline text-sm">${t.name} ↗</a>
            <span class="text-xs font-medium text-slate-400">${t.badge}</span>
          </div>
          <div class="text-xs text-slate-300"><strong>المجاني:</strong> ${t.freeDesc}</div>
          <div class="text-xs text-slate-500"><strong>المدفوع:</strong> ${t.paidDesc}</div>
        </div>
      `).join("");
    }
    document.querySelectorAll(".vfilter-btn").forEach(btn => btn.addEventListener("click", () => renderVpnTools(btn.dataset.vfilter)));
    renderVpnTools("all");

    // VPN Chart
    function initVpnChart(datasetKey) {
      document.querySelectorAll(".vmetric-btn").forEach(btn => {
        const active = btn.dataset.vmetric === datasetKey;
        btn.className = active
          ? "vmetric-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100"
          : "vmetric-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300";
      });
      const ctx = document.getElementById("vpnChart");
      const sub = document.getElementById("vpnChartSub");
      if (!ctx) return;
      if (vpnChartInst) vpnChartInst.destroy();

      const note = document.getElementById("vpnChartNote");
      if (datasetKey === "mdpi2025") {
        sub.textContent = "المصدر: MDPI Computers (أغسطس 2025) — VMware & Azure";
        if (note) note.textContent = "وفق MDPI Computers (2025)، تفوّق WireGuard في VMware (210.64 مقابل 110.34 Mbps وفقدان حزم 12.35% مقابل 47.01%)، بينما تفوّق OpenVPN تحت التأخير العالي في Azure (120 مقابل 60 Mbps).";
        vpnChartInst = new Chart(ctx, {
          type: "bar",
          data: {
            labels: ["نقل TCP في VMware (Mbps)", "فقدان الحزم VMware (%)", "نقل Azure بتأخير عالٍ (Mbps)"],
            datasets: [
              { label: "WireGuard", data: [210.64, 12.35, 60], backgroundColor: "#2a9d8f", borderRadius: 5 },
              { label: "OpenVPN", data: [110.34, 47.01, 120], backgroundColor: "#4f83b3", borderRadius: 5 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: "#cbd5e1", font: { family: "Tajawal" } } } },
            scales: {
              y: { ticks: { color: "#94a3b8" }, grid: { color: "rgba(148, 163, 184, 0.14)" } },
              x: { ticks: { color: "#cbd5e1", font: { family: "Tajawal" } }, grid: { display: false } }
            }
          }
        });
      } else {
        sub.textContent = "المصدر: GhostShield Open Benchmark (2026) وMDPI Cryptography (أغسطس 2026)";
        if (note) note.textContent = "أثبتت اختبارات 2026 أن WireGuard (على مستوى النواة وبجميع أنوية المعالج) أسرع بـ 3.4× عبر UDP و4.9× عبر TCP من OpenVPN أحادي الخيط؛ كما أكدت MDPI Cryptography (أغسطس 2026) تفوّق WireGuard وIPsec تحت ضغط المعالج وفقدان الحزم (حيث هبط OpenVPN إلى 4.83 Mbps).";
        vpnChartInst = new Chart(ctx, {
          type: "bar",
          data: {
            labels: ["مقابل OpenVPN (UDP)", "مقابل OpenVPN (TCP)"],
            datasets: [
              { label: "WireGuard (مضاعف السرعة ×)", data: [3.4, 4.9], backgroundColor: "#2a9d8f", borderRadius: 5 },
              { label: "OpenVPN (الخط الأساسي 1×)", data: [1.0, 1.0], backgroundColor: "#4f83b3", borderRadius: 5 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: "#cbd5e1", font: { family: "Tajawal" } } } },
            scales: {
              y: { max: 6, ticks: { color: "#94a3b8", callback: v => v + "×" }, grid: { color: "rgba(148, 163, 184, 0.14)" } },
              x: { ticks: { color: "#cbd5e1", font: { family: "Tajawal" } }, grid: { display: false } }
            }
          }
        });
      }
    }
    document.querySelectorAll(".vmetric-btn").forEach(btn => btn.addEventListener("click", () => initVpnChart(btn.dataset.vmetric)));

    // Flip Flashcards (Clean Light Academic Style)
    function renderFlashcards() {
      const grid = document.getElementById("flashcardsGrid");
      grid.innerHTML = FLASHCARDS.map((card, i) => `
        <div class="flip-card" data-card="${i}">
          <div class="flip-inner">
            <div class="flip-front bg-[#19212c] border border-slate-800 border-t-4 border-t-[#4f83b3] shadow-sm">
              <span class="text-[11px] font-bold text-teal-400">سؤال #${i + 1}</span>
              <div class="text-sm font-extrabold text-slate-100 leading-relaxed">${card.q}</div>
              <div class="text-[11px] text-slate-400">اضغط لقلب البطاقة وإظهار الإجابة ↻</div>
            </div>
            <div class="flip-back bg-[#162c2e] border border-[#2a9d8f]/60 shadow-sm">
              <span class="text-[11px] font-bold text-teal-300">الإجابة الصحيحة</span>
              <div class="text-xs md:text-sm text-slate-200 leading-relaxed">${card.a}</div>
              <div class="text-[11px] text-teal-400">اضغط للعودة للسؤال ↺</div>
            </div>
          </div>
        </div>
      `).join("");

      grid.querySelectorAll(".flip-card").forEach(card => {
        card.addEventListener("click", () => card.classList.toggle("flipped"));
      });
    }

    // Quiz & References
    function renderQuiz() {
      const container = document.getElementById("quizContainer");
      container.innerHTML = QUIZ_DATA.map((item, qIdx) => {
        const chosen = quizAnswers[qIdx];
        const isAnswered = chosen !== undefined;
        return `
          <div class="rounded-lg bg-[#141b24] border border-slate-800 p-4 space-y-2.5">
            <div class="font-bold text-sm text-slate-100">${item.q}</div>
            <div class="grid gap-1.5">
              ${item.options.map((opt, oIdx) => {
                let cls = "bg-[#19212c] border-slate-700 text-slate-200 hover:bg-[#222f3e]";
                if (isAnswered) {
                  if (oIdx === item.correct) cls = "bg-[#162c2e] border-[#2a9d8f] text-teal-200 font-bold";
                  else if (oIdx === chosen) cls = "bg-[#2b181d] border-rose-700 text-rose-200";
                  else cls = "bg-[#161d27] border-slate-800 text-slate-500";
                }
                return `<button type="button" data-q="${qIdx}" data-o="${oIdx}" class="quiz-opt text-right px-3.5 py-2 rounded-md border text-xs md:text-sm ${cls}">${opt}</button>`;
              }).join("")}
            </div>
            ${isAnswered ? `<div class="text-xs p-2.5 rounded-md ${chosen === item.correct ? 'bg-[#162c2e] text-teal-200 border border-[#2a9d8f]/50' : 'bg-[#2b181d] text-rose-200 border border-rose-800/60'}">${item.explain}</div>` : ""}
          </div>
        `;
      }).join("");

      container.querySelectorAll(".quiz-opt").forEach(btn => {
        btn.addEventListener("click", () => {
          const q = Number(btn.dataset.q);
          const o = Number(btn.dataset.o);
          if (quizAnswers[q] !== undefined) return;
          quizAnswers[q] = o;
          let score = 0;
          QUIZ_DATA.forEach((it, i) => { if (quizAnswers[i] === it.correct) score++; });
          document.getElementById("quizScorePill").textContent = `النتيجة: ${score} / ${QUIZ_DATA.length}`;
          renderQuiz();
        });
      });
    }

    document.getElementById("resetQuizBtn").addEventListener("click", () => {
      quizAnswers = {};
      document.getElementById("quizScorePill").textContent = `النتيجة: 0 / ${QUIZ_DATA.length}`;
      renderQuiz();
    });

    function renderReferences(filter) {
      document.querySelectorAll(".rfilter-btn").forEach(btn => {
        const active = btn.dataset.rfilter === filter;
        btn.className = active
          ? "rfilter-btn px-2.5 py-1 rounded text-xs font-bold bg-[#2a527a] text-slate-100"
          : "rfilter-btn px-2.5 py-1 rounded text-xs font-medium bg-[#202a37] text-slate-300";
      });
      const list = REFERENCES.filter(r => filter === "all" || r.cat === filter);
      document.getElementById("referencesList").innerHTML = list.map(r => `
        <a href="${r.url}" target="_blank" rel="noopener noreferrer" class="block rounded-lg bg-[#141b24] border border-slate-800 hover:border-teal-500 p-3 transition">
          <div class="font-bold text-slate-100 leading-snug">${r.title} ↗</div>
          <div class="text-teal-400 mt-1">${r.org}</div>
        </a>
      `).join("");
    }
    document.querySelectorAll(".rfilter-btn").forEach(btn => btn.addEventListener("click", () => renderReferences(btn.dataset.rfilter)));

    renderFlashcards();
    renderQuiz();
    renderReferences("all");
  </script>
</body>
</html>