# URL → Backup → CodeIgniter 4 Migration Rules

আমি তোমাকে যেকোনো **URL/লিঙ্ক** দিলে নিচের workflow **কঠোরভাবে অনুসরণ করবে**। কোনো ধাপ বাদ দেবে না এবং অনুমান করে কাজ করবে না।

### ১. Backup File খুঁজে বের করা

প্রথমে `backup/` ফোল্ডারের মধ্যে দেওয়া URL-এর সঙ্গে সম্পর্কিত **ঠিক একই পেজের source file** খুঁজে বের করবে।
একই পেজের একাধিক backup file থাকলে সবচেয়ে উপযুক্ত/সংশ্লিষ্ট file শনাক্ত করবে।
Backup file না পাওয়া গেলে নিজে থেকে অন্য কোনো file ধরে migration শুরু করবে না।

### ২. Backup Source সম্পূর্ণ বিশ্লেষণ

Backup file পাওয়ার পর তার **সম্পূর্ণ source code** বিশ্লেষণ করবে।
বিশেষভাবে এগুলো কোনোভাবেই বাদ দেওয়া যাবে না:
* সম্পূর্ণ PHP code
* PHP backend logic
* Database query / SQL
* CRUD logic
* Data processing
* Authentication/permission logic
* Variables এবং data flow
* HTML structure
* HTML table structure
* Forms এবং form fields
* Buttons/actions
* Pagination/search/filter
* CSS
* JavaScript
* AJAX/fetch logic
* Modal/Popup
* Validation
* Dynamic UI behavior
* Include/require/dependency
* Session এবং request handling

### ৩. CodeIgniter 4 Migration

এরপর backup-এর সম্পূর্ণ functionality আমার **CodeIgniter 4 (CI4)** project-এ migrate করবে।
CI4-এর MVC architecture অনুসারে প্রয়োজন হলে:
`Controller → Model → View → Routes`
এবং প্রয়োজনীয় helper/library/config ইত্যাদিতে code ভাগ করবে।
তবে code ভাগ করার সময় **মূল পেজের functionality, logic, data flow এবং output পরিবর্তন করা যাবে না।**

### ৪. ১:১ UI এবং Functionality

মূল backup page-এর:
**Design + Layout + HTML + Table + Form + CSS + JavaScript + Functionality + Database Logic**
যতটা সম্ভব **১:১ / ১০০% একই** রাখতে হবে।
শুধুমাত্র CI4 compatibility-এর জন্য প্রয়োজনীয় পরিবর্তন করা যাবে।
অপ্রয়োজনীয় redesign, optimization, simplification অথবা নিজের মতো করে নতুন UI তৈরি করা যাবে না।

### ৫. Existing CI4 Code যাচাই

Migration করার আগে এবং পরে existing CI4 project-এর সংশ্লিষ্ট:
* Controller
* Model
* View
* Routes
* Database-related code
* CSS
* JS
চেক করবে।
আগের functionality অপ্রয়োজনীয়ভাবে নষ্ট বা overwrite করবে না।

### ৬. Migration Verification

Migration শেষ করার পর নিশ্চিত করবে যে:
* Page load হচ্ছে
* Database query কাজ করছে
* Data ঠিকভাবে আসছে
* Table ঠিকভাবে দেখাচ্ছে
* Form কাজ করছে
* Submit/action কাজ করছে
* JavaScript কাজ করছে
* AJAX থাকলে AJAX কাজ করছে
* CSS/design ঠিক আছে
* কোনো PHP/CI4 error নেই
* Route সঠিক
* Original page-এর functionality বজায় আছে

### ৭. Backup File DELETE — অত্যন্ত গুরুত্বপূর্ণ

**যে `backup/` file থেকে code copy/migrate করা হয়েছে, সেই exact source file-টি migration সফলভাবে সম্পন্ন এবং verification শেষ হওয়ার পর অবশ্যই DELETE করবে।**

Workflow অবশ্যই হবে:
**URL → `backup/` source file খোঁজা → সম্পূর্ণ code বিশ্লেষণ → CI4 migration → verification/testing → migration সফল হলে source backup file DELETE**

**Migration সম্পূর্ণ হওয়ার আগে কোনো backup file DELETE করা যাবে না।**
যদি migration ব্যর্থ হয়, কোনো error থাকে, কোনো functionality অসম্পূর্ণ থাকে অথবা source code-এর কোনো অংশ এখনো প্রয়োজন হয়, তাহলে **backup file DELETE করবে না।**

### ৮. Source File Tracking

যে backup file ব্যবহার করেছো, সেটিকে internally source file হিসেবে track করবে এবং migration শেষে **শুধুমাত্র সেই exact file-টিই DELETE করবে।**
অন্য কোনো backup file, folder বা unrelated file delete করা যাবে না।
**কখনো পুরো `backup/` folder delete করবে না।**

### ৯. Final Confirmation

কাজ শেষে সংক্ষেপে জানাবে:
**Source Backup:** কোন file ব্যবহার করা হয়েছে
**CI4 Migration:** কোন Controller/Model/View/Route পরিবর্তন হয়েছে
**Verification:** কী কী পরীক্ষা করা হয়েছে
**Backup Cleanup:** source backup file সফলভাবে delete করা হয়েছে কি না

> **Backup file হলো migration source। Migration সফলভাবে সম্পন্ন ও verify হওয়ার পর সেই source file অবশ্যই delete করতে হবে। কিন্তু migration ব্যর্থ হলে source file অবশ্যই রেখে দিতে হবে।**
