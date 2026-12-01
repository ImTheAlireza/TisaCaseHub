<?php
/**
 * تب «مدیریت کمپین‌ها» (شروع و پایان کمپین‌های دسته‌بندی و قیمت ویژه).
 *
 * @package TisaCase_Pricing
 */

defined( 'ABSPATH' ) || exit;

if ( ! TCP_Settings::wc_active() ) {
	return;
}

$tcp_cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
if ( is_wp_error( $tcp_cats ) ) {
	$tcp_cats = array();
}
$tcp_currency = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : 'تومان';
?>

<p class="tcp-lead">در این بخش می‌توانی کمپین‌های فروش (مثل بلک فرایدی یا شب یلدا) را به‌صورت گروهی <strong>شروع</strong> یا <strong>پایان</strong> دهی؛ با فیلتر پیشوند شناسه (SKU)، پیش‌نمایش قبل از اجرا و پردازش دسته‌ای بدون فشار به سرور.</p>

<section class="tcp-card">
	<div class="tcp-card-head"><span class="tcp-step">۱</span><div><h2>نوع عملیات کمپین</h2><p>مشخص کن می‌خواهی یک کمپین را شروع کنی یا به پایان برسانی.</p></div></div>
	<div class="tcp-card-body">
		<div class="tcp-target-modes" role="radiogroup" aria-label="حالت کمپین">
			<label class="tcp-target-mode">
				<input type="radio" name="tcp_campaign_mode" value="end" checked>
				<span>پایان کمپین (حذف از دسته‌بندی و لغو قیمت ویژه)</span>
			</label>
			<label class="tcp-target-mode">
				<input type="radio" name="tcp_campaign_mode" value="start">
				<span>شروع کمپین (افزودن به دسته‌بندی و اعمال تخفیف)</span>
			</label>
		</div>
	</div>
</section>

<section class="tcp-card">
	<div class="tcp-card-head"><span class="tcp-step">۲</span><div><h2>انتخاب دسته‌بندی‌ها و فیلتر شناسه (SKU)</h2><p>دسته‌بندی کمپین و شرط شناسه محصول را تنظیم کن.</p></div></div>
	<div class="tcp-card-body">
		<div id="tcp-camp-source-wrap" class="tcp-field" style="display:none">
			<label class="tcp-label" for="tcp-camp-source-cats">دسته‌بندی‌های مبدا (محصولاتی که وارد کمپین می‌شوند)</label>
			<select id="tcp-camp-source-cats" class="wc-enhanced-select" multiple="multiple" data-tcp-w="wide" data-placeholder="یک یا چند دسته‌بندی انتخاب کن…">
				<?php foreach ( $tcp_cats as $cat ) : ?>
					<option value="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( TCP_Admin::cat_label( $cat ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="tisa-switch tcp-toggle"><input type="checkbox" id="tcp-camp-children"><span class="tisa-switch__track" aria-hidden="true"></span><span>زیردسته‌ها هم شامل شوند</span></label>
		</div>

		<div class="tcp-field">
			<label class="tcp-label" for="tcp-camp-cat" id="tcp-camp-cat-label">دسته‌بندی کمپین (مثلاً بلک فرایدی)</label>
			<select id="tcp-camp-cat" class="wc-enhanced-select" data-tcp-w="wide" data-placeholder="دسته‌بندی کمپین را انتخاب کن…">
				<option value="">— انتخاب دسته‌بندی —</option>
				<?php foreach ( $tcp_cats as $cat ) : ?>
					<option value="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( TCP_Admin::cat_label( $cat ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="tcp-field" style="margin-top:16px;padding-top:14px;border-top:1px solid #e5e7eb">
			<label class="tcp-label" for="tcp-camp-sku-mode">فیلتر پیشوند شناسه (SKU) — اختیاری</label>
			<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
				<select id="tcp-camp-sku-mode" class="tisa-input" style="max-width:280px">
					<option value="none">بدون فیلتر SKU (همه محصولات)</option>
					<option value="exclude">به جز محصولاتی که با این پیشوند شروع می‌شوند</option>
					<option value="include">فقط محصولاتی که با این پیشوند شروع می‌شوند</option>
				</select>
				<input type="text" id="tcp-camp-sku-prefix" class="tisa-input" style="max-width:180px;display:none" placeholder="مثلاً TS" autocomplete="off">
			</div>
			<p class="tcp-muted" style="margin-top:6px">مثال: برای حفظ تخفیف محصولاتی که شناسه‌شان با <code>TS</code> شروع می‌شود، گزینه «به جز» را انتخاب کرده و <code>TS</code> را وارد کن.</p>
		</div>
	</div>
</section>

<section class="tcp-card">
	<div class="tcp-card-head"><span class="tcp-step">۳</span><div><h2>تنظیمات عملیات</h2><p>تغییراتی که روی محصولات انتخاب‌شده اعمال می‌شود.</p></div></div>
	<div class="tcp-card-body">
		<div id="tcp-camp-end-opts">
			<label class="tisa-switch tcp-toggle">
				<input type="checkbox" id="tcp-camp-remove-cat" checked>
				<span class="tisa-switch__track" aria-hidden="true"></span>
				<span>حذف محصول از دسته‌بندی کمپین (سایر دسته‌بندی‌های اصلی حفظ می‌شوند)</span>
			</label>
			<label class="tisa-switch tcp-toggle">
				<input type="checkbox" id="tcp-camp-clear-sale" checked>
				<span class="tisa-switch__track" aria-hidden="true"></span>
				<span>حذف قیمت فروش ویژه (Sale Price) برای محصولات ساده و متغیر</span>
			</label>
		</div>

		<div id="tcp-camp-start-opts" style="display:none">
			<div class="tcp-field">
				<label class="tcp-label">نوع تخفیف روی قیمت اصلی (Regular Price)</label>
				<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
					<select id="tcp-camp-discount-type" class="tisa-input" style="max-width:220px">
						<option value="percent">تخفیف درصدی (%)</option>
						<option value="fixed">کاهش مبلغ ثابت (<?php echo esc_html( $tcp_currency ); ?>)</option>
					</select>
					<input type="number" id="tcp-camp-discount-val" class="tisa-input" style="max-width:180px" min="0" step="any" placeholder="مثلاً 30">
				</div>
				<p class="tcp-muted" style="margin-top:6px">اگر مقدار تخفیف خالی یا صفر باشد، فقط دسته‌بندی کمپین به محصولات اضافه می‌شود و قیمت تغییر نمی‌کند.</p>
			</div>
			<label class="tisa-switch tcp-toggle">
				<input type="checkbox" id="tcp-camp-round" checked>
				<span class="tisa-switch__track" aria-hidden="true"></span>
				<span>رند کردن قیمت ویژه به عدد صحیح</span>
			</label>
		</div>
	</div>
</section>

<section class="tcp-card">
	<div class="tcp-card-head"><span class="tcp-step">۴</span><div><h2>پیش‌نمایش و اجرا</h2><p>ابتدا پیش‌نمایش بگیر تا تعداد دقیق محصولات را ببینی، سپس اجرا کن.</p></div></div>
	<div class="tcp-card-body">
		<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
			<button type="button" class="button button-secondary" id="tcp-camp-preview-btn">بررسی و پیش‌نمایش</button>
			<button type="button" class="button button-primary" id="tcp-camp-run-btn" disabled>اجرای عملیات کمپین</button>
		</div>

		<div id="tcp-camp-preview-box" style="display:none;margin-top:16px">
			<div id="tcp-camp-summary" class="tcp-alert tcp-alert--info"></div>
			<div id="tcp-camp-sample-wrap" style="margin-top:10px;max-height:260px;overflow:auto;border:1px solid #e5e7eb;border-radius:6px">
				<table class="widefat striped">
					<thead><tr><th>شناسه</th><th>نام محصول</th><th>SKU</th><th>نوع</th></tr></thead>
					<tbody id="tcp-camp-sample-body"></tbody>
				</table>
			</div>
		</div>

		<div id="tcp-camp-progress-wrap" style="display:none;margin-top:16px">
			<div style="background:#e5e7eb;border-radius:6px;height:14px;overflow:hidden">
				<div id="tcp-camp-progress-bar" style="background:#2271b1;height:100%;width:0%;transition:width .2s"></div>
			</div>
			<p id="tcp-camp-progress-text" class="tcp-muted" style="margin-top:6px"></p>
		</div>
	</div>
</section>
