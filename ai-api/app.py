# AI Attendance System — Face Verification Engine
# Uses the face_recognition library exactly as scheduled.

from flask import Flask, request, jsonify
import cv2
import numpy as np
import base64
import mysql.connector
import face_recognition

app = Flask(__name__)

# --- Stateless API ---
# Database connection removed to allow running on PythonAnywhere free tier.
# The API now expects both images to be provided in the request.
def decode_base64_image(image_data):
    """Safely decode a base64 image (with or without data-URI prefix)."""
    try:
        if ',' in image_data:
            image_data = image_data.split(',')[1]
        # Fix padding if needed
        padding = 4 - len(image_data) % 4
        if padding != 4:
            image_data += '=' * padding
        img_bytes = base64.b64decode(image_data)
        img_array = np.frombuffer(img_bytes, dtype=np.uint8)
        img = cv2.imdecode(img_array, cv2.IMREAD_COLOR)
        return img
    except Exception as e:
        print(f"[decode_base64_image] Error: {e}")
        return None

# ============================================================
# ROUTE: /verify  (POST)
# Called by PHP backend with user_id + base64 webcam image
# ============================================================
@app.route('/verify', methods=['POST'])
def verify_face():
    try:
        data = request.get_json(force=True, silent=True)
        if not data:
            return jsonify({"match": False, "message": "Invalid JSON payload."}), 400

        user_id = data.get('user_id')
        captured_image_b64 = data.get('image', '')

        if not user_id or not captured_image_b64:
            return jsonify({"match": False, "message": "Missing user_id or image."}), 400

        profile_image_b64 = data.get('profile_image', '')

        if not profile_image_b64:
            return jsonify({
                "match": False,
                "message": "Profile photo missing in request."
            })

        # ---- STEP 2: Decode Both Images ----
        profile_img  = decode_base64_image(profile_image_b64)
        captured_img = decode_base64_image(captured_image_b64)

        if profile_img is None:
            return jsonify({"match": False, "message": "Could not decode profile photo from database."})
        if captured_img is None:
            return jsonify({"match": False, "message": "Could not decode webcam image."})

        # Convert images from BGR (OpenCV) to RGB (face_recognition requirement)
        profile_rgb = cv2.cvtColor(profile_img, cv2.COLOR_BGR2RGB)
        captured_rgb = cv2.cvtColor(captured_img, cv2.COLOR_BGR2RGB)

        # ---- STEP 3: Get Face Encodings (face_recognition library) ----
        profile_encodings = face_recognition.face_encodings(profile_rgb)
        captured_encodings = face_recognition.face_encodings(captured_rgb)

        if len(profile_encodings) == 0:
            return jsonify({"match": False, "message": "No face found in your profile photo. Please re-upload a clear photo."})
        if len(captured_encodings) == 0:
            return jsonify({"match": False, "message": "No face detected in webcam frame. Please align your face properly."})

        # Use the first face found in each image
        known_encoding = profile_encodings[0]
        unknown_encoding = captured_encodings[0]

        # ---- STEP 4: Face Match Logic (face_recognition library)
        # compare_faces returns a list of booleans. 
        # Default tolerance is 0.6. We lower it to 0.5 to make it stricter (harder to pass).
        results = face_recognition.compare_faces([known_encoding], unknown_encoding, tolerance=0.4)
        is_match = bool(results[0])

        # Calculate distance for logging/debugging
        face_distances = face_recognition.face_distance([known_encoding], unknown_encoding)
        match_score = round(float(face_distances[0]), 4)
        
        print(f"[VERIFY] User: {user_id} | Match: {is_match} | Distance: {match_score} (Threshold: 0.5)")

        if is_match:
            return jsonify({
                "match": True,
                "confidence": 100,
                "message": f"Face Recognized! (Score: {match_score})"
            })
        else:
            return jsonify({
                "match": False,
                "confidence": 0,
                "message": "Face verification failed. Access denied."
            })

    except Exception as e:
        import traceback
        print(f"[ERROR] AI Engine Failure: {str(e)}")
        traceback.print_exc()
        return jsonify({"match": False, "message": f"AI Engine Error: {str(e)}"}), 500


# ============================================================
# ROUTE: /health  (GET)
# ============================================================
@app.route('/health', methods=['GET'])
def health():
    return jsonify({"status": "live", "engine": "face_recognition", "version": "3.0"})


if __name__ == '__main__':
    print("=" * 50)
    print("  AI Attendance — Face Verification Server")
    print("  Engine : face_recognition")
    print("  URL    : http://127.0.0.1:5000")
    print("=" * 50)
    app.run(host='127.0.0.1', port=5000, debug=False)
