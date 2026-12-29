<?php
declare(strict_types=1);

// المصدر الوحيد لواجهة العرض هو ملف HTML؛ هذا الملف يضيف فقط لوحة PHP التجريبية.

// تقييد الجلسة على كوكي، ومنع إعادة استخدام معرف جلسة غير معروف أو نقله عبر الرابط.
ini_set("session.use_strict_mode", "1");
ini_set("session.use_only_cookies", "1");
ini_set("session.use_trans_sid", "0");
ini_set("session.gc_maxlifetime", (string) (30 * 24 * 60 * 60));

// ضبط خصائص كوكي الجلسة: عدم قراءته أو تعديله بواسطة JavaScript، ومدة صلاحية محددة،
// واستخدام Secure تلقائياً عند HTTPS، ومنع إرسال الكوكي عبر سياق موقع آخر.
session_set_cookie_params([
    "lifetime" => 30 * 24 * 60 * 60,
    "path" => "/",
    "httponly" => true,
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "samesite" => "Lax",
]);

session_start();

// عداد زيارات مستمر في الجلسة؛ يزداد عند كل طلب تحميل أو تحديث للصفحة.
if (!isset($_SESSION["demo_visit_count"]) || !is_int($_SESSION["demo_visit_count"])) {
    $_SESSION["demo_visit_count"] = 0;
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $_SESSION["demo_visit_count"]++;
}

// رؤوس حماية إضافية للنسخة التجريبية: منع التفسير الخاطئ للنوع، ومنع تضمين الصفحة،
// وتحديد سياق المرجع والصلاحيات المتاحة للمتصفح.
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: geolocation=(), camera=(), microphone=()");

$visitorName = "";
$demoMessage = "";
$hasSubmittedName = isset($_SESSION["demo_name_submitted"]) && $_SESSION["demo_name_submitted"] === true;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // تحقق من جانب الخادم، لا الاعتماد على maxlength في المتصفح وحده.
    $visitorName = trim((string) ($_POST["visitor_name"] ?? ""));
    $validLength = preg_match('/^.{1,50}$/us', $visitorName) === 1;
    $hasControlCharacters = preg_match('/[\x00-\x1F\x7F]/', $visitorName) === 1;

    if ($visitorName !== "" && $validLength && !$hasControlCharacters) {
        // تخزين الاسم داخل الجلسة بعد التحقق؛ وإعادة توجيه POST بصيغة 303 لمنع إعادة الإرسال.
        $_SESSION["demo_name_submitted"] = true;
        $_SESSION["demo_visitor_name"] = $visitorName;
        header("Location: " . $_SERVER["REQUEST_URI"], true, 303);
        exit;
    } elseif ($visitorName !== "") {
        $demoMessage = "الاسم غير صالح؛ يرجى استخدام 50 حرفاً كحد أقصى دون أحرف تحكم.";
    } else {
        $demoMessage = "يرجى إدخال اسم.";
    }
}

if ($hasSubmittedName) {
    $visitorName = (string) ($_SESSION["demo_visitor_name"] ?? "");
    $demoMessage = "مرحباً " . $visitorName . "! تم استلام الاسم بواسطة PHP.";
}

$htmlPath = __DIR__ . DIRECTORY_SEPARATOR . "vpn_proxy & اختبار الاختراق.html";
$html = is_file($htmlPath) ? file_get_contents($htmlPath) : false;

if ($html === false) {
    http_response_code(500);
    exit("تعذر تحميل ملف العرض الرئيسي.");
}

$timezone = new DateTimeZone("Asia/Damascus");
$serverTime = (new DateTimeImmutable("now", $timezone))->format("Y-m-d H:i");
$visitCount = $_SESSION["demo_visit_count"];

// حماية من XSS عند إدراج اسم المستخدم والرسالة داخل HTML:
// تحويل أحرف HTML الخاصة إلى كيانات قبل إدراج القيم في الصفحة.
$escapedName = htmlspecialchars($visitorName, ENT_QUOTES, "UTF-8");
$escapedMessage = htmlspecialchars($demoMessage, ENT_QUOTES, "UTF-8");
$visitorCountRow = '&nbsp;•&nbsp; عدد زياراتك: <span class="text-slate-200">' . $visitCount . '</span>';

$welcomeMessage = $hasSubmittedName
    ? "مرحباً " . $visitorName . "! تم استلام الاسم بواسطة PHP."
    : ($demoMessage !== ""
        ? $demoMessage
        : "مرحباً بك في النسخة التجريبية. أدخل اسمك لفتح لوحة الزيارة.");

$demoPanel = <<<HTML
    <!-- لوحة تجريبية تُضاف إلى العرض الرئيسي ولا تغيّر واجهته الأصلية. -->
    <section class="rounded-xl border border-teal-700/50 bg-[#19212c] p-4 md:p-5">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="text-xs text-slate-400">
          وقت الخادم بتوقيت سوريا: <span class="ltr-code text-slate-200">{$serverTime}</span>
          {$visitorCountRow}
        </div>
        <form method="post" action="" class="flex flex-col sm:flex-row gap-2">
          <label for="visitorName" class="sr-only">الاسم</label>
          <input
            id="visitorName"
            name="visitor_name"
            type="text"
            maxlength="50"
            value="{$escapedName}"
            placeholder="اكتب اسمك"
            autocomplete="name"
            class="rounded-lg bg-[#141a23] border border-slate-700 px-3 py-2 text-sm text-slate-100 focus:outline-none focus:border-teal-600"
          />
          <button type="submit" class="rounded-lg bg-[#1f7a70] hover:bg-[#298d82] px-4 py-2 text-sm font-bold text-white transition">
            إرسال
          </button>
        </form>
      </div>
      <div class="mt-3 rounded-lg border border-slate-700 bg-[#141b24] px-3 py-2 text-sm text-slate-200" aria-live="polite">
        {$welcomeMessage}
      </div>
    </section>

HTML;

$marker = '  <main class="max-w-5xl mx-auto px-4 py-8 space-y-8">';

if (substr_count($html, $marker) !== 1) {
    http_response_code(500);
    exit("تعذر دمج لوحة PHP مع ملف العرض الرئيسي.");
}

echo str_replace($marker, $marker . PHP_EOL . $demoPanel, $html);
