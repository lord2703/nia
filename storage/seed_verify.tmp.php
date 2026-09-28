<?php
use Illuminate\Support\Facades\DB;
$now = now();
DB::statement('SET FOREIGN_KEY_CHECKS=0');
foreach (['contributions','farmers','pending_registrations','notifications','irrigation_areas','collector_areas','audit_logs','login_logs','system_settings'] as $t) DB::table($t)->truncate();
DB::statement('SET FOREIGN_KEY_CHECKS=1');
foreach ([['IA-001','Upper Canal','Capoyuan'],['IA-002','Lower Canal','Barbaza'],['IA-003','East Lateral',null]] as $a)
    DB::table('irrigation_areas')->insert(['area_code'=>$a[0],'area_name'=>$a[1],'location'=>$a[2],'status'=>'active','created_at'=>$now]);
DB::table('collector_areas')->insert(['collector_id'=>2,'area_code'=>'IA-001','assigned_at'=>$now]);
$names = ['Juan Dela Cruz','Maria Santos',"Pedro O'Brien",'Ana Reyes','Jose <b>Rizal</b>','Luz Villanueva'];
foreach ($names as $i => $n) {
    DB::table('farmers')->insert([
        'farmer_id'=>sprintf('F%03d',$i+1),'name'=>$n,'irrigation_area'=>'IA-00'.(($i%3)+1),'contact'=>'0917000000'.$i,
        'email'=>$i%2 ? null : "f$i@example.com",'date_of_birth'=>'1980-01-0'.($i+1),'address'=>'Brgy '.$i,'farm_size'=>1.5+$i,
        'crop_type'=>'Rice','civil_status'=>$i%2?'Married':'Single','status'=>$i==5?'Inactive':'Active','total_paid'=>0,
        'membership_fee_paid'=>$i<3?100:null,'membership_status'=>$i<3?'Paid':'Pending','receipt_no'=>sprintf('C%03d',$i+1),
        'created_at'=>$now->copy()->subDays(40-$i),'updated_at'=>$now]);
}
$st = ['Paid','Pending','Overdue'];
for ($i = 0; $i < 20; $i++) {
    $s = $st[$i % 3];
    DB::table('contributions')->insert([
        'receipt_no'=>sprintf('C%03d',$i+10),'invoice_no'=>sprintf('%07d',$i+1),'farmer_id'=>sprintf('F%03d',($i%6)+1),
        'contribution_date'=>$now->copy()->subDays($i*9)->toDateString(),'amount'=>500+$i*25,'status'=>$s,
        'payment_method'=>$i%2?'Cash':'GCash','remarks'=>$i%4?null:'Remark '.$i,'cropping_season'=>$i%2?'Wet Season':'Dry Season',
        'created_at'=>$now->copy()->subDays($i),'updated_at'=>$now]);
    if ($s === 'Paid') DB::table('farmers')->where('farmer_id',sprintf('F%03d',($i%6)+1))->increment('total_paid',500+$i*25);
}
foreach ([['pending',2],['pending',null],['approved',2],['rejected',3]] as $k=>[$rs,$by]) {
    DB::table('pending_registrations')->insert([
        'farmer_id'=>sprintf('F%03d',50+$k),'name'=>'Applicant '.$k,'irrigation_area'=>'IA-001','contact'=>'0918000000'.$k,
        'email'=>"app$k@example.com",'status'=>'Active','submitted_by'=>$by,'submitted_at'=>$now->copy()->subDays($k),
        'review_status'=>$rs,'reviewed_by'=>$rs==='pending'?null:1,'reviewed_at'=>$rs==='pending'?null:$now,
        'review_note'=>$rs==='rejected'?'Incomplete papers':null,'receipt_no'=>sprintf('C%03d',90+$k)]);
}
DB::table('notifications')->insert(['type'=>'info','title'=>'Welcome','message'=>'System ready','for_role'=>'collector','for_user_id'=>null,'is_read'=>0,'created_at'=>$now]);
DB::table('audit_logs')->insert(['action'=>'Add Farmer','module'=>'Farmers','description'=>'Seed','performed_by'=>1,'ip_address'=>'127.0.0.1','created_at'=>$now]);
echo "seeded\n";
