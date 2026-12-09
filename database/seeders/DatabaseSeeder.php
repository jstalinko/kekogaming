<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function products()
    {
        $products = array(
            array('id' => '1','service_id' => '1','item' => '5 Diamonds ( 5 + 0 )','name' => 'Diamond','price' => '1446','provider_id' => '1','provider_item' => 'ML5_0-S13','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '2','service_id' => '1','item' => '14 Diamonds ( 13 + 1 )','name' => 'Diamond','price' => '3548','provider_id' => '1','provider_item' => 'ML13_1-S27','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '3','service_id' => '1','item' => '28 Diamonds ( 26 + 2 )','name' => 'Diamond','price' => '7096','provider_id' => '1','provider_item' => 'ML26_2-S27','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '4','service_id' => '1','item' => '42 Diamonds ( 38 + 4 )','name' => 'Diamond','price' => '10644','provider_id' => '1','provider_item' => 'ML38_4-S27','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '5','service_id' => '1','item' => '56 Diamonds ( 51 + 5 )','name' => 'Diamond','price' => '14191','provider_id' => '1','provider_item' => 'ML51_5-S27','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '6','service_id' => '1','item' => '70 Diamonds ( 64 + 6 )','name' => 'Diamond','price' => '17739','provider_id' => '1','provider_item' => 'ML64_6-S27','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '7','service_id' => '1','item' => '86 Diamonds ( 78 + 8 )','name' => 'Diamond','price' => '19425','provider_id' => '1','provider_item' => 'ML78_8-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '8','service_id' => '1','item' => '114 Diamonds ( 104 + 10 )','name' => 'Diamond','price' => '26198','provider_id' => '1','provider_item' => 'ML104_10-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '9','service_id' => '1','item' => '140 Diamonds ( 127 + 13 )','name' => 'Diamond','price' => '35478','provider_id' => '1','provider_item' => 'ML127_13-S27','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '10','service_id' => '1','item' => '172 Diamonds ( 156 + 16 )','name' => 'Diamond','price' => '38849','provider_id' => '1','provider_item' => 'ML156_16-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '11','service_id' => '1','item' => '257 Diamonds ( 234 + 23 )','name' => 'Diamond','price' => '58273','provider_id' => '1','provider_item' => 'ML234_23-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '12','service_id' => '1','item' => '285 Diamonds ( 260 + 25 )','name' => 'Diamond','price' => '65047','provider_id' => '1','provider_item' => 'ML260_25-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '13','service_id' => '1','item' => '344 Diamonds ( 312 + 32 )','name' => 'Diamond','price' => '77697','provider_id' => '1','provider_item' => 'ML312_32-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '14','service_id' => '1','item' => '372 Diamonds ( 338 + 34 )','name' => 'Diamond','price' => '84471','provider_id' => '1','provider_item' => 'ML338_34-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '15','service_id' => '1','item' => '429 Diamonds ( 390 + 39 )','name' => 'Diamond','price' => '97122','provider_id' => '1','provider_item' => 'ML390_39-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '16','service_id' => '1','item' => '514 Diamonds ( 468 + 46 )','name' => 'Diamond','price' => '116546','provider_id' => '1','provider_item' => 'ML468_46-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '17','service_id' => '1','item' => '556 Diamonds ( 506 + 50 )','name' => 'Diamond','price' => '126703','provider_id' => '1','provider_item' => 'ML506_50-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '18','service_id' => '1','item' => '570 Diamonds ( 519 + 51 )','name' => 'Diamond','price' => '130091','provider_id' => '1','provider_item' => 'ML519_51-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '19','service_id' => '1','item' => '600 Diamonds ( 546 + 54 )','name' => 'Diamond','price' => '135970','provider_id' => '1','provider_item' => 'ML546_54-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '20','service_id' => '1','item' => '706 Diamonds ( 625 + 81 )','name' => 'Diamond','price' => '155394','provider_id' => '1','provider_item' => 'ML625_81-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '21','service_id' => '1','item' => '720 Diamonds ( 638 + 82 )','name' => 'Diamond','price' => '158781','provider_id' => '1','provider_item' => 'ML638_82-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '22','service_id' => '1','item' => '878 Diamonds ( 781 + 97 )','name' => 'Diamond','price' => '194243','provider_id' => '1','provider_item' => 'ML781_97-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '23','service_id' => '1','item' => '963 Diamonds ( 859 + 104 )','name' => 'Diamond','price' => '213667','provider_id' => '1','provider_item' => 'ML859_104-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '24','service_id' => '1','item' => '977 Diamonds ( 872 + 105 )','name' => 'Diamond','price' => '217054','provider_id' => '1','provider_item' => 'ML872_105-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '25','service_id' => '1','item' => '1135 Diamonds ( 1015 + 120 )','name' => 'Diamond','price' => '252516','provider_id' => '1','provider_item' => 'ML1015_120-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '26','service_id' => '1','item' => '1163 Diamonds ( 1041 + 122 )','name' => 'Diamond','price' => '259289','provider_id' => '1','provider_item' => 'ML1041_122-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '27','service_id' => '1','item' => '1412 Diamonds ( 1250 + 162 )','name' => 'Diamond','price' => '310788','provider_id' => '1','provider_item' => 'ML1250_162-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '28','service_id' => '1','item' => '1454 Diamonds ( 1288 + 166 )','name' => 'Diamond','price' => '320946','provider_id' => '1','provider_item' => 'ML1288_166-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '29','service_id' => '1','item' => '2195 Diamonds ( 1860 + 335 )','name' => 'Diamond','price' => '466182','provider_id' => '1','provider_item' => 'ML1860_335-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '30','service_id' => '1','item' => '2901 Diamonds ( 2485 + 416 )','name' => 'Diamond','price' => '621576','provider_id' => '1','provider_item' => 'ML2485_416-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '31','service_id' => '1','item' => '3688 Diamonds ( 3099 + 589 )','name' => 'Diamond','price' => '776971','provider_id' => '1','provider_item' => 'ML3099_589-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '32','service_id' => '1','item' => '4394 Diamonds ( 3724 + 670 )','name' => 'Diamond','price' => '932365','provider_id' => '1','provider_item' => 'ML3724_670-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '33','service_id' => '1','item' => '5532 Diamonds ( 4649 + 883 )','name' => 'Diamond','price' => '1165456','provider_id' => '1','provider_item' => 'ML4649_883-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '34','service_id' => '1','item' => '6238 Diamonds ( 5274 + 964 )','name' => 'Diamond','price' => '1320850','provider_id' => '1','provider_item' => 'ML5274_964-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '35','service_id' => '1','item' => '7727 Diamonds ( 6509 + 1218 )','name' => 'Diamond','price' => '1631638','provider_id' => '1','provider_item' => 'ML6509_1218-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '36','service_id' => '1','item' => '9288 Diamonds ( 7740 + 1548 )','name' => 'Diamond','price' => '1942426','provider_id' => '1','provider_item' => 'ML7740_1548-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '37','service_id' => '1','item' => '12976 Diamonds ( 10839 + 2137 )','name' => 'Diamond','price' => '2719397','provider_id' => '1','provider_item' => 'ML10839_2137-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '38','service_id' => '1','item' => '18576 Diamonds ( 15480 + 3096 )','name' => 'Diamond','price' => '3884854','provider_id' => '1','provider_item' => 'ML15480_3096-S42','created_at' => '2023-02-02 16:56:53','updated_at' => '2023-02-02 16:56:53'),
            array('id' => '39','service_id' => '2','item' => '40 Vouchers','name' => 'Vouchers','price' => '9579','provider_id' => '1','provider_item' => 'AOV40-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '40','service_id' => '2','item' => '90 Vouchers','name' => 'Vouchers','price' => '19158','provider_id' => '1','provider_item' => 'AOV90-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '41','service_id' => '2','item' => '230 Vouchers','name' => 'Vouchers','price' => '47895','provider_id' => '1','provider_item' => 'AOV230-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '42','service_id' => '2','item' => '470 Vouchers','name' => 'Vouchers','price' => '95790','provider_id' => '1','provider_item' => 'AOV470-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '43','service_id' => '2','item' => '950 Vouchers','name' => 'Vouchers','price' => '191580','provider_id' => '1','provider_item' => 'AOV950-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '44','service_id' => '2','item' => '1430 Vouchers','name' => 'Vouchers','price' => '287370','provider_id' => '1','provider_item' => 'AOV1430-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '45','service_id' => '2','item' => '2390 Vouchers','name' => 'Vouchers','price' => '478950','provider_id' => '1','provider_item' => 'AOV2390-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '46','service_id' => '2','item' => '4800 Vouchers','name' => 'Vouchers','price' => '957900','provider_id' => '1','provider_item' => 'AOV4800-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '47','service_id' => '2','item' => '24050 Vouchers','name' => 'Vouchers','price' => '4789500','provider_id' => '1','provider_item' => 'AOV24050-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '48','service_id' => '2','item' => '48200 Vouchers','name' => 'Vouchers','price' => '9579000','provider_id' => '1','provider_item' => 'AOV48200-S47','created_at' => '2023-02-02 17:31:03','updated_at' => '2023-02-02 17:31:03'),
            array('id' => '49','service_id' => '3','item' => '5 Diamonds','name' => 'Diamonds','price' => '811','provider_id' => '1','provider_item' => 'FF5-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '50','service_id' => '3','item' => '10 Diamonds','name' => 'Diamonds','price' => '1622','provider_id' => '1','provider_item' => 'FF10-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '51','service_id' => '3','item' => '20 Diamonds','name' => 'Diamonds','price' => '2702','provider_id' => '1','provider_item' => 'FF20-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '52','service_id' => '3','item' => '25 Diamonds','name' => 'Diamonds','price' => '3513','provider_id' => '1','provider_item' => 'FF25-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '53','service_id' => '3','item' => '30 Diamonds','name' => 'Diamonds','price' => '4323','provider_id' => '1','provider_item' => 'FF30-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '54','service_id' => '3','item' => '40 Diamonds','name' => 'Diamonds','price' => '5405','provider_id' => '1','provider_item' => 'FF40-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '55','service_id' => '3','item' => '50 Diamonds','name' => 'Diamonds','price' => '6485','provider_id' => '1','provider_item' => 'FF50-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '56','service_id' => '3','item' => '55 Diamonds','name' => 'Diamonds','price' => '7296','provider_id' => '1','provider_item' => 'FF55-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '57','service_id' => '3','item' => '70 Diamonds','name' => 'Diamonds','price' => '8918','provider_id' => '1','provider_item' => 'FF70-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '58','service_id' => '3','item' => '80 Diamonds','name' => 'Diamonds','price' => '10539','provider_id' => '1','provider_item' => 'FF80-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '59','service_id' => '3','item' => '90 Diamonds','name' => 'Diamonds','price' => '11619','provider_id' => '1','provider_item' => 'FF90-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '60','service_id' => '3','item' => '95 Diamonds','name' => 'Diamonds','price' => '12430','provider_id' => '1','provider_item' => 'FF95-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '61','service_id' => '3','item' => '100 Diamonds','name' => 'Diamonds','price' => '12971','provider_id' => '1','provider_item' => 'FF100-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '62','service_id' => '3','item' => '120 Diamonds','name' => 'Diamonds','price' => '15403','provider_id' => '1','provider_item' => 'FF120-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '63','service_id' => '3','item' => '130 Diamonds','name' => 'Diamonds','price' => '17024','provider_id' => '1','provider_item' => 'FF130-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '64','service_id' => '3','item' => '140 Diamonds','name' => 'Diamonds','price' => '17835','provider_id' => '1','provider_item' => 'FF140-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '65','service_id' => '3','item' => '145 Diamonds','name' => 'Diamonds','price' => '18646','provider_id' => '1','provider_item' => 'FF145-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '66','service_id' => '3','item' => '150 Diamonds','name' => 'Diamonds','price' => '19457','provider_id' => '1','provider_item' => 'FF150-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '67','service_id' => '3','item' => '160 Diamonds','name' => 'Diamonds','price' => '20537','provider_id' => '1','provider_item' => 'FF160-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '68','service_id' => '3','item' => '190 Diamonds','name' => 'Diamonds','price' => '24320','provider_id' => '1','provider_item' => 'FF190-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '69','service_id' => '3','item' => '200 Diamonds','name' => 'Diamonds','price' => '25942','provider_id' => '1','provider_item' => 'FF200-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '70','service_id' => '3','item' => '210 Diamonds','name' => 'Diamonds','price' => '26753','provider_id' => '1','provider_item' => 'FF210-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '71','service_id' => '3','item' => '250 Diamonds','name' => 'Diamonds','price' => '32157','provider_id' => '1','provider_item' => 'FF250-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '72','service_id' => '3','item' => '280 Diamonds','name' => 'Diamonds','price' => '35941','provider_id' => '1','provider_item' => 'FF280-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '73','service_id' => '3','item' => '300 Diamonds','name' => 'Diamonds','price' => '38372','provider_id' => '1','provider_item' => 'FF300-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '74','service_id' => '3','item' => '355 Diamonds','name' => 'Diamonds','price' => '44588','provider_id' => '1','provider_item' => 'FF355-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '75','service_id' => '3','item' => '350 Diamonds','name' => 'Diamonds','price' => '44588','provider_id' => '1','provider_item' => 'FF350-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '76','service_id' => '3','item' => '400 Diamonds','name' => 'Diamonds','price' => '50803','provider_id' => '1','provider_item' => 'FF400-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '77','service_id' => '3','item' => '420 Diamonds','name' => 'Diamonds','price' => '53505','provider_id' => '1','provider_item' => 'FF420-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '78','service_id' => '3','item' => '425 Diamonds','name' => 'Diamonds','price' => '53776','provider_id' => '1','provider_item' => 'FF425-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '79','service_id' => '3','item' => '475 Diamonds','name' => 'Diamonds','price' => '60261','provider_id' => '1','provider_item' => 'FF475-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '80','service_id' => '3','item' => '500 Diamonds','name' => 'Diamonds','price' => '63233','provider_id' => '1','provider_item' => 'FF500-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '81','service_id' => '3','item' => '510 Diamonds','name' => 'Diamonds','price' => '64855','provider_id' => '1','provider_item' => 'FF510-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '82','service_id' => '3','item' => '545 Diamonds','name' => 'Diamonds','price' => '69449','provider_id' => '1','provider_item' => 'FF545-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '83','service_id' => '3','item' => '565 Diamonds','name' => 'Diiamonds','price' => '71340','provider_id' => '1','provider_item' => 'FF565-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '84','service_id' => '3','item' => '600 Diamonds','name' => 'Diiamonds','price' => '76474','provider_id' => '1','provider_item' => 'FF600-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '85','service_id' => '3','item' => '635 Diamonds','name' => 'Diiamonds','price' => '80258','provider_id' => '1','provider_item' => 'FF635-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '86','service_id' => '3','item' => '720 Diamonds','name' => 'Diiamonds','price' => '89175','provider_id' => '1','provider_item' => 'FF720-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '87','service_id' => '3','item' => '800 Diamonds','name' => 'Diiamonds','price' => '99714','provider_id' => '1','provider_item' => 'FF800-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '88','service_id' => '3','item' => '860 Diamonds','name' => 'Diiamonds','price' => '107010','provider_id' => '1','provider_item' => 'FF860-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '89','service_id' => '3','item' => '930 Diamonds','name' => 'Diiamonds','price' => '115928','provider_id' => '1','provider_item' => 'FF930-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '90','service_id' => '3','item' => '1000 Diamonds','name' => 'Diamonds','price' => '124845','provider_id' => '1','provider_item' => 'FF1000-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '91','service_id' => '3','item' => '1050 Diamonds','name' => 'Diamonds','price' => '131330','provider_id' => '1','provider_item' => 'FF1050-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '92','service_id' => '3','item' => '1075 Diamonds','name' => 'Diamonds','price' => '133763','provider_id' => '1','provider_item' => 'FF1075-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '93','service_id' => '3','item' => '1080 Diamonds','name' => 'Diamonds','price' => '134573','provider_id' => '1','provider_item' => 'FF1080-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '94','service_id' => '3','item' => '1450 Diamonds','name' => 'Diamonds','price' => '179972','provider_id' => '1','provider_item' => 'FF1450-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '95','service_id' => '3','item' => '2000 Diamonds','name' => 'Diamonds','price' => '243205','provider_id' => '1','provider_item' => 'FF2000-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '96','service_id' => '3','item' => '7290 Diamonds','name' => 'Diamonds','price' => '891750','provider_id' => '1','provider_item' => 'FF7290-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '97','service_id' => '3','item' => '36500 Diamonds','name' => 'Diamonds','price' => '4458750','provider_id' => '1','provider_item' => 'FF36500-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '98','service_id' => '3','item' => '73100 Diamonds','name' => 'Diamonds','price' => '8917500','provider_id' => '1','provider_item' => 'FF73100-S24','created_at' => '2023-02-02 17:40:50','updated_at' => '2023-02-02 17:40:50'),
            array('id' => '99','service_id' => '4','item' => '60 Genesis Crystals','name' => 'Genesis Crystals','price' => '12395','provider_id' => '1','provider_item' => 'GI60-S1','created_at' => '2023-02-02 17:44:18','updated_at' => '2023-02-02 17:44:18'),
            array('id' => '100','service_id' => '4','item' => '300 + 30 Genesis Crystals','name' => 'Genesis Crystals','price' => '62323','provider_id' => '1','provider_item' => 'GI330-S14','created_at' => '2023-02-02 17:44:18','updated_at' => '2023-02-02 17:44:18'),
            array('id' => '101','service_id' => '4','item' => '980 + 110 Genesis Crystals','name' => 'Genesis Crystals','price' => '187586','provider_id' => '1','provider_item' => 'GI1090-S14','created_at' => '2023-02-02 17:44:18','updated_at' => '2023-02-02 17:44:18'),
            array('id' => '102','service_id' => '4','item' => '1980 + 260 Genesis Crystals','name' => 'Genesis Crystals','price' => '406797','provider_id' => '1','provider_item' => 'GI2240-S14','created_at' => '2023-02-02 17:44:18','updated_at' => '2023-02-02 17:44:18'),
            array('id' => '103','service_id' => '4','item' => '3280 + 600 Genesis Crystals','name' => 'Genesis Crystals','price' => '626009','provider_id' => '1','provider_item' => 'GI3940-S14','created_at' => '2023-02-02 17:44:18','updated_at' => '2023-02-02 17:44:18'),
            array('id' => '104','service_id' => '4','item' => '6480 + 1600 Genesis Crystals','name' => 'Genesis Crystals','price' => '1252326','provider_id' => '1','provider_item' => 'GI8080-S14','created_at' => '2023-02-02 17:44:18','updated_at' => '2023-02-02 17:44:18'),
            array('id' => '105','service_id' => '5','item' => '125 Points','name' => 'Points','price' => '14685','provider_id' => '1','provider_item' => 'VAL125-S3','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '106','service_id' => '5','item' => '300 Points','name' => 'Points','price' => '30340','provider_id' => '1','provider_item' => 'VAL300-S14','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '107','service_id' => '5','item' => '420 Points','name' => 'Points','price' => '48380','provider_id' => '1','provider_item' => 'VAL420-S15','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '108','service_id' => '5','item' => '420 Points','name' => 'Points','price' => '48950','provider_id' => '1','provider_item' => 'VAL420-S3','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '109','service_id' => '5','item' => '625 Points','name' => 'Points','price' => '60680','provider_id' => '1','provider_item' => 'VAL625-S14','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '110','service_id' => '5','item' => '700 Points','name' => 'Points','price' => '77408','provider_id' => '1','provider_item' => 'VAL700-S15','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '111','service_id' => '5','item' => '700 Points','name' => 'Points','price' => '78320','provider_id' => '1','provider_item' => 'VAL700-S3','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '112','service_id' => '5','item' => '1125 Points','name' => 'Points','price' => '106190','provider_id' => '1','provider_item' => 'VAL1125-S14','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '113','service_id' => '5','item' => '1375 Points','name' => 'Points','price' => '145140','provider_id' => '1','provider_item' => 'VAL1375-S15','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '114','service_id' => '5','item' => '1375 Points','name' => 'Points','price' => '146850','provider_id' => '1','provider_item' => 'VAL1375-S3','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '115','service_id' => '5','item' => '1650 Points','name' => 'Points','price' => '151598','provider_id' => '1','provider_item' => 'VAL1650-S14','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '116','service_id' => '5','item' => '1950 Points','name' => 'Points','price' => '181938','provider_id' => '1','provider_item' => 'VAL1950-S14','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '117','service_id' => '5','item' => '2400 Points','name' => 'Points','price' => '241900','provider_id' => '1','provider_item' => 'VAL2400-S15','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '118','service_id' => '5','item' => '2400 Points','name' => 'Points','price' => '244750','provider_id' => '1','provider_item' => 'VAL2400-S3','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '119','service_id' => '5','item' => '3400 Points','name' => 'Points','price' => '303195','provider_id' => '1','provider_item' => 'VAL3400-S14','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '120','service_id' => '5','item' => '4000 Points','name' => 'Points','price' => '387039','provider_id' => '1','provider_item' => 'VAL4000-S15','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '121','service_id' => '5','item' => '4000 Points','name' => 'Points','price' => '391600','provider_id' => '1','provider_item' => 'VAL4000-S3','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '122','service_id' => '5','item' => '7000 Points','name' => 'Points','price' => '606390','provider_id' => '1','provider_item' => 'VAL7000-S14','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '123','service_id' => '5','item' => '8150 Points','name' => 'Points','price' => '774077','provider_id' => '1','provider_item' => 'VAL8150-S15','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08'),
            array('id' => '124','service_id' => '5','item' => '8150 Points','name' => 'Points','price' => '783200','provider_id' => '1','provider_item' => 'VAL8150-S3','created_at' => '2023-02-02 17:49:08','updated_at' => '2023-02-02 17:49:08')
          );
          return $products;          
    }
    public function services()
    {
        $services = array(
            array('id' => '1','name' => 'Mobile Legends','category' => 'game','description' => 'Jual Diamond Mobile Legends','image' => '/images/mobile-legends_08022023.png','slug' => 'mobile-legends','required_form' => '2','form_fields' => '["User ID","Zone ID"]','created_at' => '2023-02-02 16:56:44','updated_at' => '2023-02-02 16:56:44'),
            array('id' => '2','name' => 'Arena Of Valor','category' => 'game','description' => 'Arena Of Valor','image' => '/images/arena-of-valor_02022023.png','slug' => 'arena-of-valor','required_form' => '1','form_fields' => '["User ID"]','created_at' => '2023-02-02 17:30:48','updated_at' => '2023-02-02 17:30:48'),
            array('id' => '3','name' => 'Free Fire','category' => 'game','description' => 'FreeFire','image' => '/images/free-fire_02022023.png','slug' => 'free-fire','required_form' => '1','form_fields' => '["User ID"]','created_at' => '2023-02-02 17:40:41','updated_at' => '2023-02-02 17:40:41'),
            array('id' => '4','name' => 'Genshin Impact','category' => 'game','description' => 'Genshin impact','image' => '/images/genshin-impact_02022023.png','slug' => 'genshin-impact','required_form' => '2','form_fields' => '["User ID","Server|os_asia:Asia,os_usa:America,os_euro:Eropa,os_cht:TW_HK_MO"]','created_at' => '2023-02-02 17:44:09','updated_at' => '2023-02-02 17:44:09'),
            array('id' => '5','name' => 'Valorant','category' => 'game','description' => 'Valoran','image' => '/images/valorant_02022023.png','slug' => 'valorant','required_form' => '1','form_fields' => '["User ID"]','created_at' => '2023-02-02 17:45:22','updated_at' => '2023-02-02 17:45:22')
          );

          return $services;
    }

    public function run()
    {
        \App\Models\User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@admin.com',
               'password' => bcrypt('password'),
               'phone'=> '6287857580910',
               'level' => 'admin',
               'apikey' => sha1('password'),
               'balance' => 1000000
        ]);

        $data = [
            [
                'name' => 'VIPAYMENT',
                'description' => 'VIPAYMENT PROVIDER',
                'status' => 'active',
            ]
            ];
        foreach($data as $d){
            \App\Models\Providers::create($d);
        }
        foreach($this->services() as $service){
            \App\Models\Services::create($service);
        }
        foreach($this->products() as $product){
            \App\Models\Products::create($product);
        }
         \App\Models\Settings::create([
            'web_name' => 'Kekogaming',
            'web_title' => 'Kekogaming - Semua game,semua topup,satu website untuk semuanya',
            'web_logo' => 'logo.png',
            'web_icon' => 'icon.png',
            'web_email' => 'kekogaming@gmail.com',
            'web_phone' => '6282133034822',
            'web_about' => 'Kekogaming adalah situs topup game online dan jual pulsa terpercaya di Indonesia. Proses cepat support semua metode pembayaran dan bank lokal Indonesia.',
            'sosmed_facebook' => '@kekogaming',
            'sosmed_twitter' => '@kekogaming',
            'sosmed_instagram' => '@kekogaming',
            'sosmed_youtube' => '@kekogaming',
            'meta_title' => 'Keko Gaming',
            'meta_description' => 'Kekogaming - Semua game,semua topup,satu website untuk semuanya',
            'meta_keyword' => 'Kekogaming - Semua game,semua topup,satu website untuk semuanya',
            'meta_author' => 'Kekogaming - Semua game,semua topup,satu website untuk semuanya',
        ]);

     
        \App\Models\Orders::factory(100)->create();

        \App\Models\Posts::factory(100)->create();

        $this->call(PageSeeder::class);
    }
}
