import zipfile, re

def extract(f):
    z = zipfile.ZipFile(f)
    x = z.read('word/document.xml').decode('utf-8', errors='ignore')
    text = re.sub(r'<[^>]+>', ' ', x)
    text = re.sub(r'\s+', ' ', text)
    return text

t1 = extract(r'C:\Users\GLC\Desktop\hotel-erp\Cahier_des_Charges_ERP_Hotelier (1).docx')
t2 = extract(r'C:\Users\GLC\Desktop\hotel-erp\Cahier_des_Charges_ERP_Hotelier_Volume2 (3).docx')
t3 = extract(r'C:\Users\GLC\Desktop\hotel-erp\Cahier_des_Charges_ERP_Hotelier_Volume3_Technique (1).docx')

# Vol 3 around 6.8 Configuration
print('==== Vol 3 §6.8 Configuration section ====')
idx = t3.find('6.8 Configuration')
print(t3[idx:idx+2500])
print()
print('==== Vol 1 — Module 6 mention (around idx 5139) ====')
print(t1[5000:5500])
print()
print('==== Vol 1 — seuils/managériale section ====')
idx = t1.find('seuils de validation managériale')
print(t1[max(0,idx-500):idx+3500])
print()
print('==== Vol 2 — Module 6 Écrans attendus ====')
idx = t2.find('Module 6 — Configuration')
print(t2[idx:idx+3000])
