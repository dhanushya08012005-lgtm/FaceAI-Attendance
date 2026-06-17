import requests
import os

def download_file(url, path):
    print(f"Downloading {url} to {path}...")
    headers = {'User-Agent': 'Mozilla/5.0'}
    response = requests.get(url, stream=True, headers=headers)
    if response.status_code == 200:
        with open(path, 'wb') as f:
            for chunk in response.iter_content(chunk_size=8192):
                f.write(chunk)
        size = os.path.getsize(path)
        print(f"Success! Size: {size} bytes")
    else:
        print(f"Failed with status code: {response.status_code}")

models = {
    "ai-api/face_recognition_sface_2021dec.onnx": "https://github.com/opencv/opencv_zoo/raw/master/models/face_recognition_sface/face_recognition_sface_2021dec.onnx",
    "ai-api/face_detection_yunet_2023mar.onnx": "https://github.com/opencv/opencv_zoo/raw/master/models/face_detection_yunet/face_detection_yunet_2023mar.onnx"
}

os.makedirs("ai-api", exist_ok=True)
for path, url in models.items():
    download_file(url, path)
