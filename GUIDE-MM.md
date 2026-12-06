# WEJP — Online တင်နည်း (အခမဲ့ InfinityFree)

## ၁။ GitHub ထဲ အရင်ထည့်ခြင်း
1. ရှိပြီးသား repo ကို backup branch တစ်ခု ခွဲထားပါ (ဥပမာ `old-version`)။
2. `main` ထဲက ဖိုင်ဟောင်းတွေကို ဖျက်ပြီး ဒီ zip ထဲက ဖိုင်အားလုံး (`.htaccess`, `.github`, `.gitignore` အပါ) ထည့်ပါ။
3. `config.php` ကို GitHub ပေါ် ဘယ်တော့မှ မတင်ပါနဲ့။

## ၂။ Hosting
1. infinityfree.com မှာ account ဖွင့်ပြီး hosting account (free subdomain) ဆောက်ပါ။
2. Control panel မှာ MySQL database ဆောက်ပါ။ host, database name, user, password ကို မှတ်ထားပါ။
3. `config.sample.php` ကို copy ကူးပြီး `config.php` လို့ နာမည်ပေးပါ။ အောက်ပါတို့ကို ဖြည့်ပါ -
   - `db_driver` = `mysql`
   - `db_host`, `db_name`, `db_user`, `db_pass`
   - `contact_email`
   - `setup_key` = ခန့်မှန်းရခက်တဲ့ စာလုံး ၁၂ လုံးအထက်
4. FileZilla နဲ့ `htdocs` ထဲ ဖိုင်အားလုံး upload လုပ်ပါ။ **`.htaccess` ဖိုင်တွေ ပါရပါမယ်** (hidden files ပြအောင် ဖွင့်ပါ)။ `tests`, `.github`, `*.md` တွေ မတင်လည်းရပါတယ်။
5. Control panel မှာ free SSL ဖွင့်ပြီး `.htaccess` အောက်ဆုံးက HTTPS စာကြောင်းတွေရဲ့ `#` ကို ဖြုတ်ပါ။
6. `https://သင့်ဆိုက်/install.php` ဖွင့်ပြီး admin account ဆောက်ပါ။ ပြီးတာနဲ့ server ပေါ်က `install.php` ကို ဖျက်ပါ။

## ၃။ လူတွေကို မဖြန့်ခင် မဖြစ်မနေ စစ်ရန်
- `/config.sample.php` နဲ့ `/database/schema.sql` ကို browser မှာ ဖွင့်ရင် **403 Forbidden** ပြရပါမယ်။
- Seeker တစ်ယောက်၊ employer တစ်ယောက် စမ်းဆောက် → အလုပ်တင် → admin က approve → လျှောက် → CV download စမ်းပါ။
- စမ်းထားတဲ့ account တွေကို ပြန်ဖျက်ပါ။

## ၄။ နေ့စဉ် အသုံးပြုပုံ
- Admin: ကုမ္ပဏီနဲ့ အလုပ်ကြော်ငြာကို approve လုပ်မှ လူတွေ မြင်ရပါမယ်။ Report နဲ့ message တွေ စစ်ပါ။
- Password မေ့သူအတွက် Admin → Users → Reset password (သူကိုယ်တိုင်ဟုတ်ကြောင်း အရင်အတည်ပြုပါ)။
- အပတ်စဉ် phpMyAdmin ကနေ database export လုပ်ပြီး `storage/uploads` ကို download ထားပါ။
