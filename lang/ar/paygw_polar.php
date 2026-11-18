<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings for paygw_polar (Arabic).
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesstoken'] = 'رمز وصول المؤسسة';
$string['accesstoken_help'] = 'في لوحة تحكم Polar، من Settings > Access Tokens، أنشئ رمزًا بالصلاحيات products:write و checkouts:write و orders:read. لبيئة الاختبار وللإنتاج رموز منفصلة. بعد الحفظ لا يُعرض الرمز مرة أخرى أبدًا: اترك الحقل فارغًا للاحتفاظ به.';
$string['back'] = 'رجوع';
$string['canceled'] = 'انتهت صلاحية عملية الدفع. لم يُقتطع أي مبلغ.';
$string['checkagain'] = 'تحقّق مرة أخرى';
$string['continue'] = 'متابعة إلى الدفع';
$string['environment'] = 'البيئة';
$string['environment:live'] = 'الإنتاج';
$string['environment:sandbox'] = 'بيئة الاختبار';
$string['environment_help'] = 'تستخدم بيئة الاختبار خوادم Polar التجريبية على sandbox.polar.sh حيث لا تتحرك أي أموال، وتعمل فيها بطاقة الاختبار 4242 4242 4242 4242. انتقل إلى الإنتاج برمز وسرّ ويب هوك خاصين بالإنتاج.';
$string['error:api'] = 'Polar: {$a}';
$string['error:busy'] = 'يجري التحقق من هذه الدفعة الآن. حاول مرة أخرى بعد لحظات.';
$string['error:currency'] = 'لا يقبل Polar الدفع بهذه العملة.';
$string['error:generic'] = '{$a}';
$string['error:owner'] = 'تمّت عملية الدفع، لكن {$a} لم يتمكّن من تسجيلها. اتصل بمدير الموقع.';
$string['error:productid'] = 'يبدو معرّف منتج Polar هكذا: 1dbfc517-0bbf-4301-9ba8-555ca42b9737. اتركه فارغًا ليُنشئ الملحق المنتجات بنفسه.';
$string['error:required'] = 'مطلوب لتفعيل Polar.';
$string['event:paymentfailed'] = 'فشل دفع Polar';
$string['event:paymentreceived'] = 'استُلمت دفعة Polar';
$string['failed'] = 'لم تنجح عملية الدفع. يمكنك المحاولة مرة أخرى.';
$string['gatewaydescription'] = 'البطاقات و Apple Pay و Google Pay وغيرها عبر Polar.';
$string['gatewayname'] = 'بطاقة أو محفظة (Polar)';
$string['method:polar'] = 'بطاقة أو Apple Pay أو Google Pay';
$string['paid'] = 'تمّ استلام الدفعة. شكرًا لك.';
$string['paywith'] = 'الدفع عبر Polar';
$string['pluginname'] = 'Polar';
$string['pluginname_desc'] = 'استقبل مدفوعات الدورات من مشترين في أي مكان عبر Polar الذي يعمل بصفته التاجر الرسمي.';
$string['privacy:metadata:paygw_polar'] = 'عمليات الدفع عبر Polar التي بدأت في هذا الموقع.';
$string['privacy:metadata:paygw_polar:amount'] = 'المبلغ المطلوب.';
$string['privacy:metadata:paygw_polar:checkoutid'] = 'معرّف عملية الدفع لدى Polar.';
$string['privacy:metadata:paygw_polar:status'] = 'حالة الدفع: قيد الانتظار أو مدفوعة أو فاشلة أو ملغاة.';
$string['privacy:metadata:paygw_polar:timecreated'] = 'تاريخ بدء عملية الدفع.';
$string['privacy:metadata:paygw_polar:userid'] = 'الشخص الذي يدفع.';
$string['privacy:metadata:polar'] = 'لإتمام الدفع تُرسَل إلى Polar قيمةُ المبلغ والعملةُ واسمُ ما يُدفع مقابله ولغةُ الدافع ومرجعٌ للعملية. يُدخل الدافع بريده الإلكتروني وبيانات الدفع في صفحة Polar وليس في Moodle.';
$string['privacy:metadata:polar:amount'] = 'المبلغ المطلوب دفعه.';
$string['privacy:metadata:polar:description'] = 'ما يُدفع مقابله.';
$string['privacy:metadata:polar:locale'] = 'لغة الدافع، لتظهر بها صفحة Polar.';
$string['privacy:metadata:polar:metadata'] = 'مرجع لهذه الدفعة في Moodle.';
$string['productid'] = 'معرّف المنتج (اختياري)';
$string['productid_help'] = 'اتركه فارغًا: يُنشئ الملحق منتجًا خاصًا على Polar لكل مقرر أو عنصر عند أول دفعة له، باسمه، ويطلب سعر Moodle في كل عملية دفع. لبيع كل شيء تحت منتج واحد أنشأته على Polar، الصق معرّفه هنا.';
$string['productname'] = 'مقرر Moodle';
$string['redirectnote'] = 'تدفع في صفحة Polar الآمنة ثم تعود إلى هنا.';
$string['secretsaved'] = 'محفوظ. اتركه فارغًا للاحتفاظ به.';
$string['waiting'] = 'لم يؤكّد Polar أي دفعة لعملية الدفع هذه بعد. إن كنت قد دفعت، فذلك يستغرق عادة بضع ثوانٍ.';
$string['webhooksecret'] = 'سرّ الويب هوك';
$string['webhooksecret_help'] = 'في لوحة تحكم Polar، من Settings > Webhooks، أضف نقطة استقبال للعنوان أدناه بصيغة Raw مع أحداث الطلبات وعمليات الدفع، ثم الصق سرّها (whsec_...). بعد الحفظ لا يُعرض السرّ مرة أخرى أبدًا: اترك الحقل فارغًا للاحتفاظ به.';
$string['webhookurl'] = 'رابط الويب هوك';
$string['webhookurl_help'] = 'أضف هذا العنوان كنقطة استقبال ويب هوك في لوحة تحكم Polar (Settings > Webhooks) بصيغة Raw، مع الأحداث order.paid و order.updated و order.refunded و checkout.updated و checkout.expired.';
