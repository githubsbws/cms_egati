<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('theme', 10);
            $table->string('code', 3);
            $table->string('short', 60);
            $table->string('value', 20);
            $table->string('image_path')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('business_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->foreign('locale')->references('code')->on('languages')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('country');
            $table->string('type');
            $table->string('name');
            $table->string('unit');
            $table->text('copy');
            $table->jsonb('facts')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'locale']);
        });

        $this->seed();
    }

    public function down(): void
    {
        Schema::dropIfExists('business_translations');
        Schema::dropIfExists('businesses');
    }

    /**
     * The three businesses of the design (Nam Ngiep 1, Hou Ju Energy, Adaro Indonesia), in Thai and English.
     */
    private function seed(): void
    {
        $locales = DB::table('languages')->pluck('code')->all();

        foreach ($this->businesses() as $business) {
            $texts = $business['texts'];
            unset($business['texts']);
            $id = DB::table('businesses')->insertGetId($business + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

            foreach ($texts as $locale => $text) {
                if (in_array($locale, $locales, true)) {
                    DB::table('business_translations')->insert(['business_id' => $id, 'locale' => $locale, 'created_at' => now(), 'updated_at' => now(), ...$text, 'facts' => json_encode($text['facts'], JSON_UNESCAPED_UNICODE)]);
                }
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function businesses(): array
    {
        return [
            [
                'slug' => 'namngiep', 'theme' => 'water', 'code' => 'LA', 'short' => 'NAM NGIEP 1', 'value' => '291',
                'image_path' => 'web-assets/hydro.png', 'source_url' => 'https://egati.co.th/th/investment/namngiep/', 'sort_order' => 1,
                'texts' => [
                    'th' => ['country' => 'สปป.ลาว', 'type' => 'พลังน้ำ', 'name' => 'บริษัท น้ำเงี้ยบ 1 พาวเวอร์ จำกัด', 'unit' => 'MW · กำลังผลิตติดตั้ง', 'copy' => 'โรงไฟฟ้าพลังน้ำใน สปป.ลาว หนึ่งในธุรกิจพลังงานระหว่างประเทศของ EGATi มีกำลังการผลิตติดตั้ง 291 เมกะวัตต์ และสถานะเดินเครื่องเชิงพาณิชย์ตามเว็บไซต์บริษัท', 'facts' => [['label' => 'ประเภทธุรกิจ', 'value' => 'โรงไฟฟ้าพลังน้ำ'], ['label' => 'กำลังผลิตติดตั้ง', 'value' => '291 เมกะวัตต์'], ['label' => 'สถานะตามต้นทาง', 'value' => 'เดินเครื่องเชิงพาณิชย์']]],
                    'en' => ['country' => 'Lao PDR', 'type' => 'Hydropower', 'name' => 'Nam Ngiep 1 Power Company Limited', 'unit' => 'MW · installed capacity', 'copy' => 'A hydropower plant in Lao PDR in EGATi’s international portfolio. The company website lists an installed capacity of 291 MW and commercial operating status.', 'facts' => [['label' => 'Business type', 'value' => 'Hydropower plant'], ['label' => 'Installed capacity', 'value' => '291 MW'], ['label' => 'Published status', 'value' => 'Commercial operation']]],
                ],
            ],
            [
                'slug' => 'houju', 'theme' => 'sun', 'code' => 'TW', 'short' => 'HOU JU ENERGY', 'value' => '37.6',
                'image_path' => 'web-assets/solar.jpeg', 'source_url' => 'https://egati.co.th/th/investment/solartw/', 'sort_order' => 2,
                'texts' => [
                    'th' => ['country' => 'ไต้หวัน', 'type' => 'โซลาร์และกักเก็บพลังงาน', 'name' => 'Hou Ju Energy Technology Corporation', 'unit' => 'MW · โซลาร์ลอยน้ำ', 'copy' => 'EGATi ลงทุนใน Hou Ju Energy Technology Corporation ในปี 2021 ด้วยสัดส่วนร้อยละ 25 โดยบริษัทเป็น Holding Company เพื่อแสวงหาโอกาสลงทุนพลังงานสะอาดในไต้หวัน มีการลงทุนโซลาร์ลอยน้ำผ่าน Yuan Yu Solar Energy Co., Ltd. และขยายสู่ระบบกักเก็บพลังงานแบบแบตเตอรี่ในปี 2022', 'facts' => [['label' => 'สัดส่วนลงทุน EGATi', 'value' => '25%'], ['label' => 'เริ่มลงทุน', 'value' => 'ปี 2021'], ['label' => 'รูปแบบบริษัท', 'value' => 'Holding Company']]],
                    'en' => ['country' => 'Taiwan', 'type' => 'Solar & storage', 'name' => 'Hou Ju Energy Technology Corporation', 'unit' => 'MW · floating solar', 'copy' => 'In 2021, EGATi acquired a 25% interest in Hou Ju Energy Technology Corporation, a holding company pursuing clean energy investment in Taiwan. Its portfolio includes floating solar through Yuan Yu Solar Energy Co., Ltd., followed by battery storage investments in 2022.', 'facts' => [['label' => 'EGATi investment share', 'value' => '25%'], ['label' => 'Investment began', 'value' => '2021'], ['label' => 'Company model', 'value' => 'Holding company']]],
                ],
            ],
            [
                'slug' => 'adaro', 'theme' => 'earth', 'code' => 'ID', 'short' => 'ADARO INDONESIA', 'value' => '50',
                'image_path' => 'web-assets/adaro-mine.webp', 'source_url' => 'https://egati.co.th/th/investment/ptadaro/', 'sort_order' => 3,
                'texts' => [
                    'th' => ['country' => 'อินโดนีเซีย', 'type' => 'ธุรกิจต้นน้ำ', 'name' => 'บริษัท Adaro Indonesia จำกัด', 'unit' => 'ล้านตัน/ปี · โดยประมาณ', 'copy' => 'Adaro Indonesia เป็นธุรกิจถ่านหินในประเทศอินโดนีเซียที่ EGATi เผยแพร่ไว้ในกลุ่มธุรกิจของบริษัท เว็บไซต์ต้นทางระบุปริมาณการผลิตประมาณ 50 ล้านตันต่อปี และสถานะดำเนินการเชิงพาณิชย์', 'facts' => [['label' => 'ประเภทธุรกิจ', 'value' => 'ถ่านหิน'], ['label' => 'ปริมาณผลิตตามต้นทาง', 'value' => 'ประมาณ 50 ล้านตันต่อปี'], ['label' => 'สถานะตามต้นทาง', 'value' => 'ดำเนินการเชิงพาณิชย์']]],
                    'en' => ['country' => 'Indonesia', 'type' => 'Upstream energy', 'name' => 'PT Adaro Indonesia', 'unit' => 'million tonnes/year · approx.', 'copy' => 'Adaro Indonesia is a coal business in Indonesia listed in EGATi’s portfolio. The source website reports production of approximately 50 million tonnes per year and commercial operating status.', 'facts' => [['label' => 'Business type', 'value' => 'Coal'], ['label' => 'Published production', 'value' => 'Approx. 50 million tonnes/year'], ['label' => 'Published status', 'value' => 'Commercial operation']]],
                ],
            ],
        ];
    }
};
