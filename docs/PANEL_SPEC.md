# Radius Sub-Reseller Panel - Feature Spec

গঠন: https://radius.yetfix.com/admin (read-only পর্যবেক্ষণ থেকে, কোনো ডেটা পরিবর্তন করা হয়নি; কাস্টমার ডেটা সংরক্ষিত নয়)।

## Sidebar
- Dashboard
- OLT Management > ONU Info
- POP > Pops / Zones
- Package > Sub Packages
- Customer Search
- Customers > Active, Add, Close, List, Deactivated, Expired, Offline, Online, Package Change, Pending, Recent (new-join)
- Support > Login Attempts, Radius Logs, Support Home
- Accounts > Bill Collection, Send to Reseller (admin)
- Reports > bKash Report, Payment History, Reseller Balance Log, POP Recharge Report, Reseller Fund Report, Income (View / Report), Expense (View / Report)
- Payment Issues
- Users / MikroTik Routers / Settings (admin)
- Roles: admin | reseller | customer (portal)

## Pages

### Dashboard  `/admin/dashboard`
- শিরোনাম/সেকশন: Customer Status
- টেবিল 1 কলাম: Task | Hours per Day
- ডেটা এন্ডপয়েন্ট: /admin/getTotalDueInfo, /admin/getPopWiseReport, /admin/getTokenReport, /admin/getPaymentReport

### Onu Information  `/admin/onu-information`
- শিরোনাম/সেকশন: Onu's information (ONU লেজার ১০ মিনিট পর পর আপডেট হয়। আপনাদের যদি ইনস্ট্যান্ট লেজার প্রয়োজন হয়, তাহলে Action থেকে বাটনে ক্লিক করুন।)
- টেবিল 1 কলাম: ID | OLT | OLT Address | OLT Name | Username | ONU ID | MAC | VLAN | Interface | Laser(Power) | Updated At | Action
- ডেটা এন্ডপয়েন্ট: /admin/singleonuinformation/:id

### POP/Zone list  `/admin/pop`
- শিরোনাম/সেকশন: Pop Recharge | Sub Manager Commission Transfer To Balance
- টেবিল 1 কলাম: Id | POP Name | Total Client | Manager Name | POP Location | POP Contact | Sub-Manager | Balance | SMS Status | Action
- ফর্ম POST /admin/syncPopForRadius:  ; বাটন: Sync for radius
- ফর্ম POST /admin/subRsellerRechargeUpdate: select:type_id, input:amount(number), input:remark(text) ; বাটন: ×, Close, Recharge
- ফর্ম POST /admin/sub-manager-commission-transfer: select:received_by, input:amount(number), textarea:note ; বাটন: ×, Close, Transfer
- ডেটা এন্ডপয়েন্ট: /admin/pop_disable, /admin/pop_enable

### Sub Package List  `/admin/sub-packages`
- টেবিল 1 কলাম: ID | Package Name
- ডেটা এন্ডপয়েন্ট: /admin/sub-packages-ajax

### Active Customer List  `/admin/active-customer`
- টেবিল 1 কলাম: ID | User name | Status | Expire | Bill Info | Package | POP/Manager | Name | Contact | Router Name | User Info | Date | Remarks
- ফর্ম GET (ajax/self): select:reseller, select:pop ; বাটন: Search
- ফর্ম POST /admin/re-sync-single-client:  ; বাটন: Re-Sync
- ডেটা এন্ডপয়েন্ট: /admin/active-customer-search

### Customer Add Form  `/admin/clients/create`
- শিরোনাম/সেকশন: Service Information | Basic Information | Address | Building Owner Contact | Connection Information | Select Client Location
- ফর্ম POST /admin/clients: input:userid(text), input:password(text), select:pop_id, select:billing_cycle, select:package_id, input:bill_amount_paid(radio), input:isStaticIpOk(checkbox), input:static_ip(text), input:ipv6(text), input:mac(text), select:distribution_point, select:connection_type, select:customer_type, input:client_name(text), input:occupation(text), input:company_name(text), input:designation(text), input:dob(text), input:father_name(text), input:mother_name(text), input:national_id(text), input:passport_no(text), input:contact_no(text), input:other_contact(text), input:(text), input:email(text), select:division, select:district, select:upazila, select:thana, select:area_select, input:area(text), input:block_sector(text), input:road_name(text), input:road_no(text), input:building_name(text), input:building_no(text), input:flat_no(text), input:box(text), input:client_latitude(text), input:client_longitude(text), input:owner_name(text), input:onwer_number(text), select:cable_type, input:from_cable(number), input:to_cable(number), input:from_cable2(number), input:to_cable2(number), input:required_cable(text), input:cable_id(text), select:cat_type, input:cat_length(number), input:onu_serial(text), input:olt_pon(text), input:olt_no(text), input:pon_port(text), input:otc(number), select:remote_access, input:remote_access_username(text), input:remote_access_password(text), input:remote_access_port(text), input:technician_name(text), textarea:remarks ; বাটন: Save
- ফর্ম GET #: input:areaname(text) ; বাটন: ×, Close, Save
- ডেটা এন্ডপয়েন্ট: /admin/addMarketer, /admin/add-upazila, /admin/add-thana, /admin/getPackageIpRange, /admin/getStaticIpRange, /admin/getPackageForPop, /admin/getResellerArea

### Customer List  `/admin/clients`
- টেবিল 1 কলাম: ID | User name | Status | Expire | Bill Info | Package | POP/Manager | Name | Contact | Router Name | User Info | Date | Remarks
- ফর্ম POST /admin/re-sync-single-client:  ; বাটন: Re-Sync
- ডেটা এন্ডপয়েন্ট: /admin/newClientSearchReport

### New Join Customer List  `/admin/list/new-join`
- শিরোনাম/সেকশন: Bill Cycle Change
- টেবিল 1 কলাম: ID | User name | Status | Expire | Bill Info | Package | POP/Manager | Name | Contact | Router Name | User Info | Date | Remarks
- ফর্ম GET (ajax/self): select:reseller, select:pop, select:marketed_by[], input:(search), select:marketing_employee_id, input:from_date(text), input:to_date(text) ; বাটন: Search, Summary Report, Summary Report By Source, Summary Report By POP
- ফর্ম POST /admin/re-sync-single-client:  ; বাটন: Re-Sync
- ফর্ম POST /admin/userBillingCycleChange: select:billCycle ; বাটন: ×, Close, Change
- ডেটা এন্ডপয়েন্ট: /admin/newClientSearchReport

### Pending Customer List  `/admin/pending-customer`
- শিরোনাম/সেকশন: Total = 0 | Approving Customers
- টেবিল 1 কলাম: ID | User name | Status | Expire | Bill Info | Package | POP/Manager | Name | Contact | Router Name | User Info | Date | Remarks | Created By
- টেবিল 2 কলাম: ID | User name | Reason
- ফর্ম GET (ajax/self): select:reseller, select:pop, select:package ; বাটন: Search
- ফর্ম POST /admin/approveAllPending: 
- ফর্ম POST /admin/firstApproveAllPending: 
- ফর্ম POST /admin/deleteAllPending: 
- ডেটা এন্ডপয়েন্ট: /admin/approve-pending-batch, /admin/pending-customer-search

### Package Change  `/admin/packageChange`
- ফর্ম GET (ajax/self): select:type, input:value(text), select:reseller, select:pop, select:area, select:billing_cycle, select:user_state, select:pack_or_sub_pack, input:expire_date(text) ; বাটন: Search, Reset
- ডেটা এন্ডপয়েন্ট: /admin/getClientDetails, /admin/get-pop-wise-pack-list, /admin/getPopWiseAreaList

### Customer Bill Collection List  `/admin/billCollection`
- টেবিল 1 কলাম: Invoice | ID | Username | Status | Name | Contact | Address | Zone/POP | Exp. Date | OTC
- ডেটা এন্ডপয়েন্ট: /admin/singlePayment

### Server Error  `/admin/bkashPaymentResellerReport`
- অবস্থা: Server Error (এই অ্যাকাউন্টে)

### View Payment History  `/admin/paymentReport`
- শিরোনাম/সেকশন: View Payment History
- ফর্ম GET #: input:from_date(text), input:to_date(text), select:reseller_id, select:pop_id, select:area, select:collected_by[], input:(search), select:user_by[], select:type, input:with_close_id(checkbox), select:per_page ; বাটন: Search, Reset
- ডেটা এন্ডপয়েন্ট: /admin/paymentReportSearch

### Sub-Manager Balance Log Report  `/admin/subResellerBalanceLog`
- ফর্ম GET (ajax/self): input:from_date(text), input:to_date(text), select:reseller, select:pop, select:log_type, input:username(text) ; বাটন: Search, Reset
- ডেটা এন্ডপয়েন্ট: /admin/sub-reseller-balance-log/batch-delete, /admin/subResellerBalanceLogReport, /admin/getSubPopOfReseller

### Sub Manager Recharge  `/admin/subResellerRechargeReport`
- ফর্ম GET (ajax/self): input:from_date(text), input:to_date(text), select:reseller, select:pop ; বাটন: Search, Reset
- ডেটা এন্ডপয়েন্ট: /admin/subResellerRechargeSearch

### Forbidden  `/admin/income`
- অবস্থা: Forbidden (এই অ্যাকাউন্টে)

### Forbidden  `/admin/income-report`
- অবস্থা: Forbidden (এই অ্যাকাউন্টে)

### Online Customer List  `/admin/online-customer`
- ফর্ম GET (ajax/self): select:reseller, select:pop, select:area ; বাটন: Search, Reset
- ডেটা এন্ডপয়েন্ট: /admin/online-customer-search, /admin/getPopWiseAreaList

### Customer Support Panel  `/admin/support-home`
- শিরোনাম/সেকশন: Connection Management
- টেবিল 3 কলাম: Action Date | Activity | Remarks
- টেবিল 4 কলাম: DateTime | User Name | Password | MAC Address | Remarks | Mikrotik
- টেবিল 5 কলাম: Action date | Action Name | Remarks | Action Taken By
- টেবিল 6 কলাম: Edit By | Old Data | New Data
- ফর্ম GET (ajax/self): select:type, input:value(text) ; বাটন: Search, Reset
- ফর্ম POST /admin/enableDisable: select:activity_name, textarea:details ; বাটন: ×, Close, Change
- ডেটা এন্ডপয়েন্ট: /admin/get-client-info, /admin/getClientById

### Server Error  `/admin/login-attempts-all`
- অবস্থা: Server Error (এই অ্যাকাউন্টে)

### Close Customer List  `/admin/list/close-list`
- শিরোনাম/সেকশন: Bill Cycle Change
- টেবিল 1 কলাম: ID | User name | Status | Expire | Bill Info | Package | POP/Manager | Name | Contact | Router Name | User Info | Date | Close Date | Remarks
- ফর্ম GET (ajax/self): select:reseller, select:pop, input:from_date(text), input:to_date(text), input:cid(text), input:username(text), input:contact(text) ; বাটন: Search
- ফর্ম POST /admin/userBillingCycleChange: select:billCycle ; বাটন: ×, Close, Change
- ডেটা এন্ডপয়েন্ট: /admin/clients/batch-restore, /admin/close-search-list

### Expired Customer List  `/admin/list/expired-Clients`
- শিরোনাম/সেকশন: Total = 0 | Bill Cycle Change
- টেবিল 1 কলাম: ID | User name | Status | Expire | Bill Info | Package | POP/Manager | Name | Contact | Router Name | User Info | Date | Remarks
- ফর্ম GET (ajax/self): select:reseller, select:pop, input:from_date(text), input:to_date(text) ; বাটন: Search
- ফর্ম POST /admin/userBillingCycleChange: select:billCycle ; বাটন: ×, Close, Change
- ডেটা এন্ডপয়েন্ট: /admin/expire-customer-search

### Deactive Customer List  `/admin/deactive-customer`
- টেবিল 1 কলাম: ID | User name | Status | Expire | Bill Info | Package | POP/Manager | Name | Contact | Router Name | User Info | Date | Remarks
- ফর্ম GET (ajax/self): input:from_date(text), input:to_date(text), select:reseller, select:pop ; বাটন: Search, Reset
- ডেটা এন্ডপয়েন্ট: /admin/deactive-customer-search

### Offline Customer List  `/admin/oflineCustomer`
- ফর্ম POST (ajax/self): select:pop, select:area ; বাটন: Search, Reset
- ডেটা এন্ডপয়েন্ট: /admin/oflineCustomerResult, /admin/getPopWiseAreaList

### Forbidden  `/admin/expense`
- অবস্থা: Forbidden (এই অ্যাকাউন্টে)

### Forbidden  `/admin/expense-report`
- অবস্থা: Forbidden (এই অ্যাকাউন্টে)

### Payment Issues  `/admin/payment-issue`
- শিরোনাম/সেকশন: Payment Issues
- টেবিল 1 কলাম: # | Type | Client (CID) | Transfer Client | Amount | Trnx ID | Trnx Type | Days | Status | Description | Remarks | Attachment | Created By | Action

### Settings Create  `/admin/settings`
- ফর্ম POST /admin/add-settings: input:company_name(text), input:logo(file), input:company_email(email), input:company_contact(text), textarea:company_location ; বাটন: Save, Reset

## Shared AJAX endpoints (layout/modal)
- /admin/clientId-search-result
- /admin/changeExpireDate
- /admin/invoice/
- /admin/sendInvoice/
- /admin/getResellerPopList
- /admin/csrf
- /admin/due-history-in-payment/
- /admin/csrf
- /admin/payment/
- /admin/clientAccount/
- /admin/paymentLog/
- /admin/CustomerRecharge
- /admin/client-info-data/
- /admin/getOnlineUser
- /admin/show-sms-balance
- /admin/show-voice-balance
- /admin/close/
- /admin/clients/
- /admin/idEnable/
- /admin/idDIsable/
- /admin/idDeactive/
- /admin/statusChange/reactive/
- /admin/getClientDetailsForPackageChange
- /admin/csrf-token
- /csrf-refresh
- /admin/customer_search
