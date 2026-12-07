<?php

return [
    'allowance_type' => [
        '1' => 'Travelling',
        '2' => 'Daily'
    ],
    'education_type' => [
        'High School',
        'Higher Secondry',
        'Graduction Course',
        'Post Graduction Course',
        'Other Course',
    ],
    // grade titles are display labels only - the keys are what gets stored on
    // users.payroll and expenses_types.payroll_id, so they must never change
    'pay_roll' => [
        '1' => 'Directors, President & VP',
        '2' => 'Sr. GM & GM',
        '3' => 'DGM, AGM & Zonal Manager',
        '4' => 'Sr. Manager & Manager (Sr. DM & DM)',
        '5' => 'Dy. Manager & Asst. Manager (Dy. DM & Asst. DM)',
        '6' => 'Sr. Executive & Executive',
        '7' => 'Dy. Executive & Asst. Executive',
        '8' => 'All Workers, Drivers, Peons',
        '9' => 'South DGM, AGM & Zonal Manager',
        '10' => 'South Sr. Manager & Manager (Sr. DM & DM)',
        '11' => 'South Dy. Manager & Asst. Manager (Dy. DM & Asst. DM)',
        '12' => 'South Sr. Executive & Executive',
        '13' => 'South Dy. Executive & Asst. Executive',
    ],
    'tour_objectives' => [
        'Customer Visit',
        'Mechanic Meet',
        'Borer Meet',
        'Retailer Meet',
        'Tractor show',
        'Promotional Item Distribution',
        'Dealer Board',
        'Wall Painting',
        'Dealer Factory Visit',
        'Executive Meet',
        'Others'
    ],
    'redeem_mode' => [
        '1' => 'Gift',
        '2' => 'Neft'
    ],
    'bank_account_types' => [
        'Savings' => 'Savings',
        'Current' => 'Current',
    ],
    'LEAD_SOURCES' => [
        'Google' => 'Google',
        'Indiamart' => 'Indiamart',
        'Justdial' => 'Justdial',
        'Instagram' => 'Instagram',
        'Facebook' => 'Facebook',
        'Self' => 'Self',
    ],
    'customer_roles' => [
        61
    ],


    'WEEK_LIST' => ['Sun' => 'Sunday', 'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday'],

    'MONTH_LIST' => ['Jan' => 'January', 'Feb' => 'February', 'Mar' => 'March', 'Apr' => 'April', 'May' => 'May', 'Jun' => 'June', 'Jul' => 'July', 'Aug' => 'August', 'Sep' => 'September', 'Oct' => 'October', 'Nov' => 'November', 'Dec' => 'December'],

    'SALES_ACHIEVEMENTS' => ['user_id' => 'User Id', 'user_name' => 'User Name', 'month' => 'Month', 'achievement' => 'Achievement', 'year' => 'Year'],

    'SALES_TARGET_USERS' => ['user_id' => 'User Id', 'user_name' => 'User Name', 'month' => 'Month', 'target' => 'Target', 'year' => 'Year'],

    'kyc_ckeckbox' => ['Proprietor\'s Photograph', 'Partners\' Photograph', 'Directors\' Photograph', 'Photograph of Shop (with Board  firm Name & GSTN)', 'Photograph of Shop (with Board  firm Name & GSTN)', 'Photograph of Shop (with Board  firm Name & GSTN)', 'Proprietor\'s PAN Card', 'Entity\'s PAN Card', 'Company\'s PAN Card', 'Visiting Card', 'Visiting Card', 'Visiting Card', 'Proprietor\'s Residence Address Proof ( Aadhar Card )', 'Partners\' Residence Address', 'Directors\' Residence Address', '-', 'Partners\' ID Proof', 'Directors\' ID Proof', '-', 'Partnership Deed / HUF Deed', 'Memo & Article of Association', '-', 'Partnership Deed Registration Copy', '-', '-', 'Authority Letter for Sign Authority', 'Board Resolution', 'GST Registration Certificate - 3 Pages', 'GST Registration Certificate - 3 Pages', 'GST Registration Certificate - 3 Pages', 'Security Deposit for Pump & Motors Dealer.10000/- and FAN Rs.5000/-,  Agri', 'Security Deposit for Pump & Motors Dealer.10000/- and FAN Rs.5000/-,  Agri - 100000/-', 'Security Deposit for Pump & Motors Dealer.10000/- and FAN Rs.5000/-,  Agri - 100000/-', 'Dealer Policy', 'Dealer Policy', 'Dealer Policy', 'Distributorship policy', 'Distributorship policy', 'Distributorship policy', 'MOU', 'MOU', 'MOU', 'Service Policy', '-', '-', 'Business Plan Duly Signed / Dealer Data Sheet', 'Business Plan Duly Signed / Dealer Data Sheet', 'Business Plan Duly Signed / Dealer Data Sheet', 'Bank Statement ( 1-3 Month )', 'Bank Statement ( 1-3 Month )', 'Bank Statement ( 1-3 Month )', 'Security CHEQUE ( 2 Nos ) Only Nationalize Bank', 'Security CHEQUE ( 2 Nos ) Only Nationalize Bank', 'Security CHEQUE ( 2 Nos ) Only Nationalize Bank', 'Dealer History Excel Sheet', 'Dealer History Excel Sheet', 'Dealer History Excel Sheet', 'Payment Declaration Letter', 'Payment Declaration Letter', 'Payment Declaration Letter'],

    'ADDRESS_TYPE' => [
        "Business"=>"business",
        "Mailing"=>"mailing",
        "Other"=>"other",
    ],

    'OPPORTUNITY_TYPES'=> ['one_time'=>'One-time','monthly'=>'Monthly','annual'=>'Annual'],
    'OPPORTUNITY_STATUS'=> ['no_show'=>'No Show','demo_book'=>'Demo Book','demo_completed'=>'Demo Completed','negotiating'=>'Negotiating','interested'=>'Interested','not_interested'=>'Not Interested'],
    

];
