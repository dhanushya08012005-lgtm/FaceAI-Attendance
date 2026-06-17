import cv2
try:
    recognizer = cv2.FaceRecognizerSF.create("", "")
    print("FaceRecognizerSF is available")
except AttributeError:
    print("FaceRecognizerSF is NOT available")
except Exception as e:
    print(f"Error: {e}")
