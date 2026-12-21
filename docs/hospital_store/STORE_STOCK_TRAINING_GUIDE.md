# Hospital Store Stock (`/Storestock`) — Staff Training & Operations Guide

> **Module URL**: `/Storestock` (Sidebar → **Hospital Stock**)  
> **Target Audience**: Store Incharge / Storekeeper, Purchase Manager, OT / X-Ray / Pathology / Ward Incharges, Nursing Staff, Billing Team, and NABH Quality Coordinator  
> **Standards Covered**: NABH 5th Edition — Chapter **MOM** (Management of Medication) & **FMS** (Facility Management & Safety)

---

## 1. मॉड्यूल का परिचय (Module Overview)

**Hospital Store Stock** हॉस्पिटल के सेंट्रल स्टोर से लेकर सभी डिपार्टमेंट्स (X-Ray, Pathology Lab, Operation Theatre, ICU, Wards) और सीधे **मरीजों (IPD/OPD/OT)** तक हर आइटम (Consumables, Films, Reagents, Liquids, Surgical Items, Implants/Lenses, Ward Medicines) की पूरी ट्रैकिंग करता है।

```mermaid
flowchart LR
    A["1. Masters Setup\n(Category, Location,\nSupplier, Items)"] --> B["2. Purchase Order (PO)\n& Approval"]
    B --> C["3. GRN & QC Check\n(Batch + Expiry)"]
    C --> D["4. Live Batch Stock\n(Central Store)"]
    D --> E1["5a. Dept Indent & Issue\n(X-Ray, Lab, Wards)"]
    D --> E2["5b. OT / Sub-Store\nTransfer"]
    D --> E3["5c. Direct Patient Issue\n(IPD / OPD / OT)"]
    E1 & E2 & E3 --> F["6. NABH Center & Reports\n(Recall, Temp Log, Billing Queue)"]
```

### मुख्य स्क्रीन और नेविगेशन (8 अलग-अलग सेक्शन)

| टैब | काम (Purpose) |
|---|---|
| **Dashboard** | आज का स्टॉक वैल्यू, Low-Stock, Near-Expiry (30/90 दिन), Open PO/GRN और Recent Issues का लाइव सार |
| **Masters** | 4 अलग पेज: **Item Master**, **Categories**, **Suppliers**, **Locations & Sub-Stores** |
| **Purchase Orders** | नया PO बनाना (Low-Stock से Auto-fill), Approve करना और PO प्रिंट करना |
| **GRN & Returns** | PO के अगेंस्ट या Direct माल रिसीव करना (Batch + Expiry + QC), स्टॉक में Post करना, और Supplier को Return (Debit Note) |
| **Issue & Transfers** | 3 अलग वर्कफ़्लो: **Department Indent**, **OT / Sub-Store Transfer**, और **Direct Patient Issue** |
| **Live Stock** | लोकेशन और बैच के हिसाब से लाइव स्टॉक, Stock Ledger, Physical Stock Reconcile, Quarantine और BMW Condemnation |
| **NABH Center** | **5-Minute Batch Recall & Patient Traceback**, **Cold-Chain Temperature Log (AM/PM)**, और **High-Alert Double-Check Register** |
| **Reports** | Department Consumption, Category-wise Stock Valuation, और Patient-wise Issue / Implant / IPD Billable Queue |

> **📸 Screenshot Placeholder #1 — Dashboard**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/01_dashboard.png`  
> ![Hospital Store Dashboard](images/01_dashboard.png)

---

## 2. Day-1 Setup: शुरू करने से पहले मास्टर कैसे बनाएँ (Step-by-Step)

सिस्टम शुरू करने के लिए हमेशा इस **सही क्रम (Order)** में मास्टर सेट करें:

### Step 2.1: Categories चेक / क्रिएट करें (`Masters → Categories`)
सिस्टम में 7 डिफ़ॉल्ट कैटेगरी पहले से बनी होती हैं (जैसे *Surgical & OT Consumables*, *Implants & Lenses (Billable)*, *Radiology & X-Ray Films*, *Pathology Reagents & Kits*, *IV Fluids & Medical Liquids*, *Hospital Medicines*, *General & Stationery*)।
1. **Masters → Categories** पर जाएँ।
2. नई कैटेगरी जोड़ने के लिए **+ Add Category** पर क्लिक करें → नाम और विवरण भरें → **Save**।

### Step 2.2: Locations & Sub-Stores सेट करें (`Masters → Locations & Sub-Stores`)
यहाँ वे सभी स्टोर और डिपार्टमेंट्स होते हैं जहाँ स्टॉक रखा या ट्रांसफर किया जाता है (जैसे *Central Hospital Store*, *Cold Chain Refrigerator (2-8°C)*, *Operation Theatre (OT)*, *X-Ray & Radiology*, *Pathology Lab*, *ICU/HDU*, *General IPD Ward*)।
1. **+ Add Location** पर क्लिक करें।
2. **Code** (जैसे `OT-2`), **Name**, **Type** और **Incharge** भरें।
3. **NABH Cold-Chain / Temp Rule**: अगर इस लोकेशन (जैसे रेफ्रिजरेटर, सेंट्रल स्टोर या लैब) का रोज़ तापमान लॉग करना ज़रूरी है, तो **Requires NABH Daily Temperature Log** पर टिक करें और **Min °C** (जैसे `2.0`) व **Max °C** (जैसे `8.0`) भरें।

### Step 2.3: Approved Suppliers जोड़ें (`Masters → Suppliers`)
1. **Masters → Suppliers → + Add Supplier**।
2. Supplier Name, Contact Person, Phone, **GSTIN**, **Drug License No.**, और **Credit Days** (जैसे 30 दिन) भरकर Save करें।

### Step 2.4: Item Master बनाएँ (`Masters → Item Master`)
यह सबसे महत्वपूर्ण मास्टर है। हर आइटम के लिए सही UOM और NABH फ्लैग्स सेट करें:
1. **+ Add Item** पर क्लिक करें।
2. **Basic Details**: Item Name, Category, Item Type (जैसे `X-Ray Film`, `Implant / Lens`, `Lab Reagent`, `Surgical / OT`), HSN Code और GST % भरें।
3. **UOM Conversion (खरीद बनाम इशू यूनिट)**:
   - *उदाहरण*: आप X-Ray Film **1 Box** में खरीदते हैं जिसमें **100 Films** होती हैं, और X-Ray डिपार्टमेंट को **Film** में इशू करते हैं:
     - `Purchase UOM` = `Box`
     - `Issue UOM` = `Film`
     - `Issue Units / Purchase` = `100`
   - जब GRN में 2 Box रिसीव होंगे, तो सिस्टम अपने आप `2 × 100 = 200 Films` स्टॉक में जोड़ देगा!
4. **Stock Levels**: `Min Level`, `Reorder Level` (इससे कम होते ही Dashboard पर Low-Stock अलर्ट और PO में Auto-suggest दिखेगा), `Max Level`, `Unit Cost` और `MRP`।
5. **NABH Safety & Billing Controls (अत्यंत महत्वपूर्ण)**:
   - **High-Alert (Double Check)**: Concentrated Electrolytes (KCl), Heparin, Insulin आदि पर टिक करें — इन्हें इशू करते समय सिस्टम दूसरे स्टाफ का नाम अनिवार्य करेगा।
   - **LASA Item + Tall-Man Name**: एक जैसे दिखने/सुनने वाले आइटम्स के लिए टिक करें और Tall-Man नाम लिखें (जैसे `dopaMINE` vs `dobuTAMINE`)।
   - **Cold-Chain (2–8°C)**: रेफ्रिजरेटेड रिएजेंट्स/वैक्सीन के लिए।
   - **Implant / Lens**: IOL Lens, Stent, Mesh, Ortho Implants के लिए (रिपोर्ट में अलग Implant टैग दिखेगा)।
   - **Default Billable (IPD)**: जिन आइटम्स की अलग से मरीज को बिलिंग होती है (जैसे Implants/Lenses), उन पर टिक करें ताकि Patient Issue स्क्रीन पर अपने आप `Billable` सेलेक्ट हो जाए।

> **📸 Screenshot Placeholder #2 — Item Master & NABH Flags Modal**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/02_item_master.png`  
> ![Item Master](images/02_item_master.png)

---

## 3. Procurement Workflow: माल खरीदना और स्टॉक में चढ़ाना (PO → GRN)

### Step 3.1: Purchase Order (PO) बनाना (`Purchase Orders → New Purchase Order`)
1. **Supplier**, **Order Date**, **Expected Delivery**, और **Payment Terms** चुनें।
2. आइटम जोड़ने के 2 तरीके हैं:
   - **Manual**: `+ Row` करके आइटम, Qty, Rate और GST % भरें।
   - **Smart Auto-Fill**: ऊपर **⚡ Load Low-Stock Items** बटन दबाएँ — सिस्टम उन सभी आइटम्स को ऑटो-लोड कर देगा जो Reorder Level से नीचे हैं!
3. **Save Draft** (बाद में एडिट/अप्रूव करने के लिए) या **Save & Approve PO** पर क्लिक करें।
4. PO लिस्ट से 🖨️ (Print) बटन दबाकर सप्लायर को भेजने के लिए PO प्रिंट करें।

> **📸 Screenshot Placeholder #3 — Create Purchase Order**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/03_purchase_order.png`  
> ![Purchase Order](images/03_purchase_order.png)

### Step 3.2: Goods Receipt Note (GRN) बनाना और स्टॉक में Post करना (`GRN & Returns → New GRN`)
जब सप्लायर माल लेकर आए:
1. PO लिस्ट में **Create GRN** बटन दबाएँ (या `GRN & Returns → New GRN` में जाकर Approved PO चुनें — बची हुई PO आइटम ऑटो-भर जाएँगी; इमरजेंसी खरीद के लिए *Direct Purchase* भी चुन सकते हैं)।
2. **Supplier Invoice No.**, **Delivery Challan No.**, **Receiving Store Location** (जैसे Central Store या Cold Storage), और **Overall QC Inspection** चुनें।
3. हर आइटम की लाइन में भरें:
   - **Batch No*** (अनिवार्य — NABH ट्रेसबिलिटी के लिए)
   - **Expiry Date** (FEFO और Near-Expiry अलर्ट के लिए)
   - **Rec Qty** (Purchase UOM में), **Free Qty**, **Rej Qty** (खराब/टूटा हुआ माल), **Conv ×**, **Rate**, **MRP**, **GST %**
   - **QC**: `Pass` (सीधे Active स्टॉक में जाएगा) या `Hold` (Quarantine में रहेगा, इशू नहीं हो पाएगा)।
4. **Save & Post to Batch Inventory** पर क्लिक करें।
   - ✅ सिस्टम अपने आप बैच बनाता है, स्टॉक लेजर अपडेट करता है, और PO को `PARTIAL RECEIVED` या `COMPLETED` मार्क कर देता है।
5. 🖨️ प्रिंट बटन से **GRN Voucher** प्रिंट करके फाइल में लगाएँ।

> **📸 Screenshot Placeholder #4 — GRN Entry & Batch Posting**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/04_grn_entry.png`  
> ![GRN Entry](images/04_grn_entry.png)

---

## 4. Daily Store Operations: स्टॉक इशू और ट्रांसफर कैसे करें

**Issue & Transfers** टैब में 3 साफ़ सेक्शन हैं — ज़रूरत के हिसाब से सही सेक्शन चुनें:

### 4.1 Department Indents & FEFO Issue (`Issue & Transfers → Department Indents & Issue`)
*कब यूज़ करें*: जब X-Ray, Pathology Lab, ICU, Ward या Housekeeping नियमित सप्लाई (Films, Gloves, Gauze, Disinfectants, Stationery) माँगते हैं।
1. बाएँ फॉर्म में **Department** चुनें, आइटम व Qty भरें और **Submit Indent** करें।
2. Store Incharge दाएँ टेबल में **Approve** बटन दबाएँ।
3. **Issue (FEFO)** बटन दबाएँ:
   - Received By (स्टाफ का नाम) भरें।
   - अगर कोई **High-Alert** आइटम है, तो NABH के अनुसार **Second Verifier Name** भरना अनिवार्य होगा।
   - सिस्टम अपने आप **सबसे पहले एक्सपायर होने वाला (FEFO)** वैलिड बैच काटता है (एक्सपायर या Quarantined बैच को कभी इशू नहीं करता)।
4. नीचे **Recent Department Issue Vouchers** से 🖨️ Issue Slip प्रिंट करके रिसीविंग साइन करवा लें।

### 4.2 OT / Sub-Store Transfer (`Issue & Transfers → OT / Sub-Store Transfer`)
*कब यूज़ करें*: जब सेंट्रल स्टोर से स्टॉक **Operation Theatre (OT)**, **X-Ray**, **Lab** या **ICU Sub-Store** में स्टॉक रखने के लिए ट्रांसफर करना हो।
1. **From Store** (Central Store) और **To Department / OT** चुनें।
2. Item और Transfer Qty भरें, Received By (जैसे OT Nurse/Tech) भरें और **Execute FEFO Transfer** पर क्लिक करें।
3. **फ़ायदा**: यह स्टॉक Central Store से घटकर **OT Sub-Store के लाइव बैच स्टॉक में जुड़ जाता है**, जिससे आपको पता रहता है कि OT में अभी किस बैच का कितना स्टॉक पड़ा है!

> **📸 Screenshot Placeholder #5 — Department Indent & OT Transfer**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/05_dept_and_ot_issue.png`  
> ![Department and OT Issue](images/05_dept_and_ot_issue.png)

### 4.3 Direct Patient Issue (`Issue & Transfers → Direct Patient Issue (IPD/OPD/OT)`)
*कब यूज़ करें*: जब कोई मेडिसिन, स्पेशल कंज्यूमेबल, स्टेंट, मेश, या **IOL लेंस / इम्प्लांट** सीधे किसी **IPD/OPD/OT मरीज** के लिए इशू किया जाए।
1. **Search Patient** बॉक्स में मरीज का **UHID, नाम, IPD नंबर या मोबाइल नंबर** टाइप करें और लिस्ट से मरीज चुनें।
2. **Issuing Store** (Central Store या OT Sub-Store), **Department/Unit**, और **Consultant/Surgeon** चुनें।
3. हर आइटम के लिए **Batch (FEFO Sorted)** चुनें, **Qty** भरें, और सही **Billing / Accountability Mode** चुनें:
   - `Non-Billable (Hospital Consumption)`: सामान्य हॉस्पिटल कंजम्प्शन (मरीज को बिल नहीं होगा, केवल अकाउंटबिलिटी और NABH ट्रेसबिलिटी रहेगी)।
   - `Package Included (IPD/OT Pkg)`: मरीज के सर्जरी/IPD पैकेज में शामिल (कॉस्ट ट्रैकिंग होगी, एक्स्ट्रा बिल नहीं होगा)।
   - `Billable (Mark for IPD Billing)`: अलग से बिल होने वाले आइटम्स (जैसे IOL लेंस, ऑर्थो इम्प्लांट) — यह **Reports → IPD Billing Queue** में `Pending` के रूप में दिखेगा ताकि बिलिंग टीम इसे IPD बिल में जोड़ सके।
4. Received By (और High-Alert होने पर Verified By) भरकर **Issue to Patient** पर क्लिक करें और **Patient Consumption Slip** प्रिंट करें।

> **📸 Screenshot Placeholder #6 — Direct Patient Issue (IPD / Implant / Billing Mode)**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/06_patient_issue.png`  
> ![Direct Patient Issue](images/06_patient_issue.png)

---

## 5. NABH 5th Edition Compliance SOPs (`NABH Center` & `Live Stock`)

| NABH नियम | सिस्टम में कहाँ और कैसे करें |
|---|---|
| **FEFO / Zero-Tolerance Expired Block** | इशू के समय सिस्टम ऑटो-FEFO बैच चुनता है और किसी भी Expired या Quarantined बैच को इशू करने से हार्ड-ब्लॉक करता है। |
| **High-Alert Double-Check** | Item Master में `High-Alert` मार्क करें → हर इशू पर Second Verifier नाम अनिवार्य होगा → **NABH Center → High-Alert Issue Register** में ऑडिट लॉग बनता है। |
| **LASA & Tall-Man Lettering** | Item Master में `LASA` + Tall-Man नाम सेट करें → सभी लिस्ट और ड्रॉपडाउन में पीले LASA बैज और Tall-Man नाम के साथ दिखेगा। |
| **5-Minute Batch Recall** | **NABH Center → Trace Batch** में Batch No डालें → तुरंत दिखेगा: (1) किस स्टोर में कितना बचा है, (2) किन डिपार्टमेंट्स में गया, (3) किन **मरीजों (UHID/IPD)** को लगा। नीचे **Quarantine Stock & Log Recall** दबाते ही सारा बचा स्टॉक लॉक हो जाएगा। |
| **Cold-Chain Temp Log (2–8°C)** | **NABH Center → Cold-Chain Temperature Log** में रोज़ AM और PM तापमान दर्ज करें। रेंज से बाहर जाने पर सिस्टम **Corrective Action** अनिवार्य करेगा और Dashboard पर अलर्ट दिखाएगा। |
| **Physical Stock Audit & BMW Disposal** | **Live Stock** में हर बैच पर **Reconcile** (गिनती मिलान), **Quarantine / Release**, और **BMW** (एक्सपायर/खराब माल का Bio-Medical Waste डिस्पोज़ल) बटन हैं — हर एक्शन के लिए NABH Audit Reason अनिवार्य है। |

> **📸 Screenshot Placeholder #7 — NABH Compliance Center (Recall & Temp Log)**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/07_nabh_center.png`  
> ![NABH Center](images/07_nabh_center.png)

> **📸 Screenshot Placeholder #8 — Live Batch Stock & Audit Actions**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/08_live_stock.png`  
> ![Live Batch Stock](images/08_live_stock.png)

---

## 6. Real-World Hospital Case Scenarios (कौन-सा केस कैसे सॉल्व करें?)

### Case 1: X-Ray डिपार्टमेंट को 50 X-Ray Films चाहिए
1. सुनिश्चित करें कि *X-Ray Film 14x17* का Item Master (`Purchase UOM = Box`, `Issue UOM = Film`, `Conv = 100`) बना है और GRN से स्टॉक चढ़ा है।
2. **Issue & Transfers → Department Indents & Issue** पर जाएँ।
3. Department = `X-Ray & Radiology Dept`, Item = `X-Ray Film 14x17`, Qty = `50` → **Submit Indent** → **Approve** → **Issue (FEFO)**।
4. Issue Slip प्रिंट करके X-Ray टेक्नीशियन से साइन करवा लें।

### Case 2: OT में IPD मरीज को Cataract सर्जरी के लिए IOL Lens और Surgical Consumables देना
1. **Consumables (Gloves, Drapes, Sutures)** के लिए: इन्हें पहले **OT / Sub-Store Transfer** से OT में स्टॉक कर सकते हैं, या सीधे मरीज के अगेंस्ट `Package Included` / `Non-Billable` में इशू कर सकते हैं।
2. **IOL Lens (Billable Implant)** के लिए:
   - **Issue & Transfers → Direct Patient Issue** खोलें।
   - मरीज का UHID / IPD No सर्च करके सेलेक्ट करें और Operating Surgeon चुनें।
   - Item = `Foldable IOL Lens`, सही **Batch No** चुनें, Qty = `1`, Billing Mode = **`Billable (Mark for IPD Billing)`** चुनें।
   - **Issue to Patient** पर क्लिक करें।
3. **Billing Team** बाद में **Reports → Patient-Wise Issue & IPD Billing Queue** में `Billable (IPD Pending)` फ़िल्टर लगाकर उस मरीज का IOL लेंस और MRP देख सकती है और IPD बिल में जोड़ सकती है।

### Case 3: Pathology Lab के 2–8°C रेफ्रिजरेटर का तापमान सुबह 10.5°C हो गया
1. **NABH Center → Cold-Chain & Store Temperature Log** में जाएँ।
2. Location = `Cold Chain Refrigerator (2-8°C)`, Shift = `AM`, Temp = `10.5` भरें।
3. सिस्टम तुरंत चेतावनी देगा कि यह 2–8°C की रेंज से बाहर है और **Corrective Action** माँगेगा (जैसे: *"Shifted reagents to backup fridge #2, called biomedical technician"*).
4. एंट्री सेव होते ही `OUT OF RANGE` बैज के साथ NABH ऑडिट लॉग बन जाएगा।

### Case 4: कंपनी ने किसी बैच (जैसे `B-2026-99`) का Recall नोटिस भेजा है
1. **NABH Center → NABH 5-Minute Batch Recall** में `B-2026-99` डालकर **Trace Batch** दबाएँ।
2. 2 सेकंड में स्क्रीन पर पूरी रिपोर्ट आ जाएगी: Central Store व OT में कितना स्टॉक बचा है, किस डिपार्टमेंट को गया, और किन-किन मरीजों (UHID/IPD) को लगा है।
3. नीचे **Execute Formal Batch Recall** में Authority (`Manufacturer`) और Reason भरकर **Quarantine Stock & Log Recall** दबाएँ।
4. सारा बचा स्टॉक तुरंत `RECALLED` हो जाएगा — अब कोई भी उसे गलती से इशू नहीं कर पाएगा। बाद में आप **GRN & Returns → Purchase Returns** से उसे सप्लायर को वापस भेज सकते हैं।

### Case 5: सप्लायर को Near-Expiry या डैमेज्ड स्टॉक वापस भेजना
1. **Dashboard** या **Live Stock** से Near-Expiry बैच देखें।
2. **GRN & Returns → Purchase Returns (Debit Note)** पर जाएँ।
3. Supplier चुनें, वह Batch चुनें, Return Qty और Reason (`Near-Expiry Return`) भरकर **Record Purchase Return** दबाएँ — बैच और स्टॉक लेजर ऑटो-एडजस्ट हो जाएँगे।

### Case 6: महीने के अंत में रिपोर्ट्स और स्टॉक वेरिफिकेशन
1. **Live Stock** में लोकेशन चुनकर फिजिकल स्टॉक से मिलान करें; अंतर होने पर **Reconcile** बटन दबाकर कारण लिखें।
2. **Reports** टैब में Date Range चुनकर देखें:
   - किस डिपार्टमेंट (X-Ray, OT, Lab, Wards) ने कितने रुपये का माल इस्तेमाल किया (**Department-Wise Consumption**),
   - आज स्टोर में कुल कितने रुपये का स्टॉक है (**Category-Wise Valuation**),
   - किन मरीजों को कौन-सा इम्प्लांट/आइटम लगा और क्या बिल होना बाकी है (**Patient-Wise Issue & IPD Billing Queue**)।

> **📸 Screenshot Placeholder #9 — Reports & IPD Billing Queue**  
> स्क्रीनशॉट सेव करें: `docs/hospital_store/images/09_reports.png`  
> ![Store Reports](images/09_reports.png)

---

## 7. Daily / Weekly / Monthly Quick Checklist (स्टोर इंचार्ज के लिए)

- **रोज़ाना (Daily)**:
  - [ ] सुबह और शाम **Cold-Chain & Store Temperature Log** भरें (`NABH Center`)।
  - [ ] **Dashboard** पर Pending Indents, Draft GRNs और Low-Stock अलर्ट चेक करें।
  - [ ] हर High-Alert आइटम इशू पर 2nd Verifier नाम दर्ज करें।
- **साप्ताहिक (Weekly)**:
  - [ ] Low-Stock आइटम्स के लिए **Load Low-Stock Items** से नया PO बनाएँ।
  - [ ] 30/60/90 दिन में एक्सपायर होने वाले बैच चेक करके वेंडर रिटर्न या हाई-यूज़ेज डिपार्टमेंट में रीडिस्ट्रीब्यूट करें।
- **मासिक (Monthly)**:
  - [ ] **Live Stock** में हाई-वैल्यू और High-Alert आइटम्स का फिजिकल स्टॉक मिलान (`Reconcile`) करें।
  - [ ] **Reports** से Department Consumption और IPD Billable Queue रिपोर्ट एडमिन/बिलिंग को शेयर करें।
