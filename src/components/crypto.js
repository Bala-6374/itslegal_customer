import CryptoJS from "crypto-js";

const SECRET_KEY = import.meta.env.VITE_SECRET_KEY;
const SECRET_IV = import.meta.env.VITE_SECRET_IV;

const key = CryptoJS.enc.Utf8.parse(SECRET_KEY);
const iv = CryptoJS.enc.Utf8.parse(SECRET_IV);

export function encryptPassport(text) {
  if (!text) return "";

  const encrypted = CryptoJS.AES.encrypt(
    CryptoJS.enc.Utf8.parse(text),
    key,
    {
      iv: iv,
      mode: CryptoJS.mode.CBC,
      padding: CryptoJS.pad.Pkcs7,
    }
  );

  // Send only ciphertext in Base64
  return CryptoJS.enc.Base64.stringify(encrypted.ciphertext);
}

export function decryptPassport(cipherText) {
  if (typeof cipherText !== "string") return "";

  const trimmedValue = cipherText.trim();
  if (!trimmedValue) return "";

  // Method 1: treat input as Base64 of raw ciphertext (what PHP returns)
  try {
    const cipherParams = CryptoJS.lib.CipherParams.create({
      ciphertext: CryptoJS.enc.Base64.parse(trimmedValue),
    });

    const decrypted = CryptoJS.AES.decrypt(cipherParams, key, {
      iv: iv,
      mode: CryptoJS.mode.CBC,
      padding: CryptoJS.pad.Pkcs7,
    });

    const plainText = decrypted.toString(CryptoJS.enc.Utf8);
    if (plainText) return plainText;
  } catch (error) {
    // continue to next attempt
  }

  // Method 2: treat input as CryptoJS-format cipher string
  try {
    const decrypted2 = CryptoJS.AES.decrypt(trimmedValue, key, {
      iv: iv,
      mode: CryptoJS.mode.CBC,
      padding: CryptoJS.pad.Pkcs7,
    });

    const plain2 = decrypted2.toString(CryptoJS.enc.Utf8);
    if (plain2) return plain2;
  } catch (error) {
    // continue to fallback
  }

  // Fallback: value may already be plaintext or an unrecognized format
  return trimmedValue;
}


// import CryptoJS from "crypto-js";

// // Must match PHP
// const SECRET_KEY = "12345678901234567890123456789012";
// const SECRET_IV = "1234567890123456";                  

// const key = CryptoJS.enc.Utf8.parse(SECRET_KEY);
// const iv = CryptoJS.enc.Utf8.parse(SECRET_IV);

// export function encryptPassport(text) {
//   if (!text) return "";

//   const encrypted = CryptoJS.AES.encrypt(
//     CryptoJS.enc.Utf8.parse(text),
//     key,
//     {
//       iv: iv,
//       mode: CryptoJS.mode.CBC,
//       padding: CryptoJS.pad.Pkcs7,
//     }
//   );

//   // Return standard Base64 representation of the encrypted payload
//   return encrypted.toString(); 
// }

// export function decryptPassport(cipherText) {
//   if (!cipherText) return "";

//   try {
//     const decrypted = CryptoJS.AES.decrypt(
//       cipherText, 
//       key, 
//       {
//         iv: iv,
//         mode: CryptoJS.mode.CBC,
//         padding: CryptoJS.pad.Pkcs7,
//       }
//     );

//     return decrypted.toString(CryptoJS.enc.Utf8);
//   } catch (error) {
//     console.error("Decryption failed:", error);
//     return "";
//   }
// }