<?php
// includes/seed.php – demo content used by setup.php
// Photos are hot-linked from Unsplash (free licence). Replace with your own anytime.

$u = fn(string $id) => "https://images.unsplash.com/$id?w=1400&q=75&auto=format&fit=crop";

return [
  'properties' => [
    // title, description, type, price, address, city, state, zip, beds, baths, area, year, parking, furnished, featured, image
    ['The Lakeside Residence, Gulshan 2', 'A four-storey private residence facing Gulshan Lake. Double-height living room, landscaped roof terrace, staff quarters and a lift. Quiet diplomatic-zone street with 24/7 security.', 'villa', 137500000, 'House 12, Road 5, Gulshan 2', 'Dhaka', 'Dhaka Division', '1212', 5, 5, 6200, 2021, 1, 1, 1, $u('photo-1613490493576-7fde63acd811')],
    ['South-facing Apartment, Bashundhara R/A', 'Bright 3-bed apartment on the 7th floor with a long south balcony. Generator, lift, rooftop garden and two covered parking spaces. Five minutes from Apollo Hospital.', 'apartment', 18500000, 'Flat 7B, Road 11, Block D, Bashundhara R/A', 'Dhaka', 'Dhaka Division', '1229', 3, 3, 1850, 2022, 1, 0, 1, $u('photo-1502672260266-1c1ef2d93688')],
    ['Family Duplex, Nasirabad Housing', 'Two-storey family home on a 5-katha plot with a front lawn, open kitchen and separate guest suite. Close to schools and GEC Circle.', 'house', 42500000, 'Plot 22, Road 3, Nasirabad Housing Society', 'Chattogram', 'Chattogram Division', '4210', 4, 4, 3400, 2016, 1, 0, 1, $u('photo-1600596542815-ffad4c1539a9')],
    ['Corner Retail Floor, Agrabad C/A', 'Ground-floor commercial space with a 60-ft glass frontage on the main Agrabad road. Suits a bank branch, showroom or restaurant.', 'commercial', 97900000, 'Agrabad Commercial Area, Block B', 'Chattogram', 'Chattogram Division', '4100', 0, 2, 3200, 2012, 1, 0, 0, $u('photo-1486406146926-c627a92ad1ab')],
    ['Residential Land, Purbachal Sector 15', 'Five-katha RAJUK plot on a 40-ft road, all utility lines ready. Clear title, mutation done. Ideal for a 6-storey building.', 'land', 22000000, 'Plot 7, Road 204, Sector 15, Purbachal', 'Dhaka', 'Dhaka Division', '1460', 0, 0, 3600, null, 0, 0, 1, $u('photo-1500382017468-9049fed747ef')],
    ['Furnished Studio, Mirpur DOHS', 'Compact furnished studio with built-in wardrobe and kitchenette. Walking distance to Mirpur 12 metro station. Good rental yield.', 'apartment', 6500000, 'Flat 2A, Road 9, Mirpur DOHS', 'Dhaka', 'Dhaka Division', '1216', 1, 1, 620, 2019, 0, 1, 0, $u('photo-1560448204-e02f11c3d0e2')],
    ['Garden House, Uposhohor', 'Single-storey brick house with a large mango and jackfruit garden, deep tube well and a covered veranda on three sides.', 'house', 16800000, 'House 41, Sector 3, Uposhohor', 'Rajshahi', 'Rajshahi Division', '6202', 3, 2, 2400, 2010, 1, 0, 0, $u('photo-1564013799919-ab600027ffc6')],
    ['Hillside Villa, Shahjalal Upashahar', 'Modern villa on a raised plot with views over tea-garden hills. Glass living pavilion, timber deck and a plunge pool.', 'villa', 68000000, 'Block C, Road 2, Shahjalal Upashahar', 'Sylhet', 'Sylhet Division', '3100', 4, 4, 4100, 2023, 1, 1, 1, $u('photo-1512917774080-9991f1c4c750')],
    ['Office Floor, Banani Road 11', 'Full 4,500 sqft office floor in a 12-storey tower, raised floors, central AC, three lifts and basement parking.', 'commercial', 112000000, 'Level 8, Road 11, Banani', 'Dhaka', 'Dhaka Division', '1213', 0, 4, 4500, 2018, 1, 0, 0, $u('photo-1497366216548-37526070297c')],
    ['Lake-view Apartment, Dhanmondi 8A', 'Renovated 3-bed apartment overlooking Dhanmondi Lake. New kitchen, Italian floor tiles and a private study.', 'apartment', 27500000, 'Flat 5C, Road 8A, Dhanmondi', 'Dhaka', 'Dhaka Division', '1209', 3, 3, 2100, 2014, 1, 1, 0, $u('photo-1600585154340-be6161a56a0c')],
  ],
  'hotels' => [
    // name, location, description, price_per_share, roi, total, sold, image, amenities
    ['Inani Bay Resort & Spa', "Cox's Bazar", '200-room beachfront resort on Marine Drive with three restaurants, a full-service spa and a conference wing. Operated under a 15-year management contract.', 55000, 12.5, 10000, 6500, $u('photo-1566073771259-6a8506099945'), ['Beach Access','Spa','Pool','Conference','Restaurant']],
    ['The Gulshan Boutique', 'Dhaka', '80 individually designed rooms, a rooftop restaurant and co-working lounge in the heart of Gulshan 1. Strong corporate occupancy year-round.', 82500, 15.0, 5000, 3800, $u('photo-1542314831-068cd1dbfeeb'), ['Rooftop Restaurant','Fitness Center','Concierge','Wifi']],
    ['Tea Valley Lodge', 'Sylhet', 'Hill resort with 150 rooms surrounded by tea estates, guided treks and an infinity pool overlooking the valley.', 66000, 10.8, 8000, 7500, $u('photo-1520250497591-112f2f40a3f4'), ['Pool','Spa','Restaurant','Adventure Tours']],
    ['Karnaphuli Convention Hotel', 'Chattogram', '350-room convention hotel with a 1,200-seat ballroom and business centre, ten minutes from Shah Amanat Airport.', 44000, 11.2, 15000, 7000, $u('photo-1551882547-ff40c63fe5fa'), ['Convention Center','Pool','Business Center','Restaurant']],
  ],
  'dev_requests' => [
    ['6-storey residential building', 'Looking for a developer for a 50/50 joint venture on a 5-katha plot.', 'Residential Building', 45000000, '24 months', 'Plot 18, Sector 11', 'Dhaka', 'Dhaka Division', 3600, 'reviewing'],
    ['Small shopping arcade', 'Two-floor arcade with 24 shops on a main-road plot near the bus stand.', 'Commercial Complex', 30000000, '18 months', 'Station Road', 'Bogura', 'Rajshahi Division', 5000, 'pending'],
  ],
];
