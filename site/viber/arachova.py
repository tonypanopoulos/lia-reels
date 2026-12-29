import numpy as np
from PIL import Image,ImageDraw
src=open('tt.py').read();exec(src[:src.index('W,H=1080,1920')].replace('lw=300','lw=900'))
W,H=1080,1920;D=np.array((9,20,28));Y='#f9a61a';w='white';G='#cfd8de';m=64;PH=1210
s=Image.open('ph/s.jpg').convert('RGB')
cw=round(1707*W/PH);x=2560-cw if cw<2560 else 0
x=min(930,2560-cw)
im=np.asarray(s.crop((x,0,x+cw,1707)).resize((W,PH),Image.LANCZOS)).astype(float)
a=np.interp(np.arange(PH),[0,300,480,820,980,1100,PH],[.6,.35,0,0,.3,.85,1])[:,None,None]
c=Image.new('RGB',(W,H),tuple(D));c.paste(Image.fromarray((im*(1-a)+D*a).astype('uint8')),(0,0));g=ImageDraw.Draw(c)
l=logo.resize((330,round(logo.height*330/logo.width)),Image.LANCZOS);c.paste(l,((W-330)//2,90),l)
t=lambda x,y,s_,z,wt,col,an='ls':(g.text((x,y),s_,font=font(z,wt),fill=col,anchor=an),print(s_,g.textbbox((x,y),s_,font=font(z,wt),anchor=an)))
t(m,1130,'Δίστομο, Ζεμενό',96,800,w);t(m,1238,'& Αράχωβα',96,800,w)
t(m,1322,'Κυριακή 10 Ιανουαρίου',58,750,Y)
t(m,1390,'Από Ξυλόκαστρο, Κιάτο, Βραχάτι και Κόρινθο',42,550,w)
# τιμή
y0,y1=1440,1700
g.rounded_rectangle((m,y0,m+330,y1),24,fill=Y);cx=m+165
t(cx,y0+52,'Μονοήμερη',40,700,'#14202a','mm');t(cx,y0+138,'30€',124,800,'#14202a','mm');t(cx,y0+222,'το άτομο',40,700,'#14202a','mm')
# QR από την αφίσα
A=Image.open('st-34981-afisa.jpg').convert('RGB');q=np.asarray(A.convert('L'))
import cv2
_,pts,_=cv2.QRCodeDetector().detectAndDecode(np.asarray(A)[:,:,::-1].copy());p=pts[0];x0,yy=p.min(0);x1,yb=p.max(0);pad=12
Q=A.crop((int(x0)-pad,int(yy)-pad,int(x1)+pad,int(yb)+pad)).resize((220,220),Image.LANCZOS)
g.rounded_rectangle((W-m-260,y0,W-m,y1),20,fill='white');c.paste(Q,(W-m-240,y0+20))
rx=W-m-290
t(rx,y0+108,'Όλες οι',38,650,w,'rs');t(rx,y0+156,'εκδρομές',38,650,w,'rs');t(rx,y0+204,'μας',38,650,w,'rs')
g.rectangle((0,1742,W,H),fill=(35,47,58))
t(m,1812,'Τηλέφωνο 27420 20555',42,750,w);t(W-m,1812,'Viber 694 417 3101',42,750,w,'rs')
t(m,1876,'Μαυρούλια 6, Κιάτο',36,550,G);t(W-m,1876,'liastravel.com',36,700,Y,'rs')
c.save('34981-viber.jpg',quality=93,subsampling=0)
print(cv2.QRCodeDetector().detectAndDecode(cv2.imread('34981-viber.jpg'))[0])
c.resize((720,1280)).save('/tmp/v.jpg')
