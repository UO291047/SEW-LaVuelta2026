# -*- coding: utf-8 -*-
"""
xml2altimetria.py

Genera el archivo altimetria.svg con el perfil altimétrico de la etapa a partir
del archivo etapaEsquema.xml, usando expresiones XPath.

El gráfico sigue el formato de la altimetría del libro de ruta de La Vuelta:
polilínea cerrada rellena de rojo, escala horizontal en km, escala vertical en
metros, nombres de la salida, la meta, los hitos (con su icono) y los puntos
anónimos con nombre que aparecen en el libro de ruta, y el desnivel positivo al pie.

@version 2.0 12/Diciembre/2026
@author: David González González
"""

import xml.etree.ElementTree as ET

# Puntos anónimos cuyo nombre aparece en la altimetría de la etapa 9 del libro de ruta
LOCALIDADES_LIBRO_RUTA = ("Finestrat", "La Nucia", "Callosa d'en Sarrià", "Orba", "Pego",
                          "Gorga", "La Torre de les Maçanes", "Relleu", "Sella")


class Etapa:
    """Lectura de los datos de la etapa con expresiones XPath"""

    def __init__(self, archivoXML):
        self.ns = {"uo": "http://www.uniovi.es"}
        self.raiz = ET.parse(archivoXML).getroot()

    def valor(self, ruta):
        return self.raiz.find(ruta, self.ns).text

    def punto(self, elemento, nombre, icono):
        """Devuelve (distancia, altitud, nombre, icono) de un hito o punto anónimo"""
        distancia = float(elemento.find("./uo:distanciaSalida", self.ns).text)
        altitud = float(elemento.find("./uo:coords/uo:altitud", self.ns).text)
        return (distancia, altitud, nombre, icono)

    def icono(self, hito):
        """Texto del icono del hito: categoría del puerto (1, 2, 3, E) o SP para el sprint"""
        tipo = hito.find("./uo:tipoHito", self.ns)
        if tipo.text == "Sprint":
            return "SP"
        categoria = tipo.get("tipo", "")
        return "E" if "especial" in categoria.lower() else categoria[:1]

    def puntos(self):
        """Salida, hitos, puntos anónimos y meta ordenados por distancia desde la salida"""
        salida = (0.0, float(self.valor("./uo:ubiSalida/uo:coords/uo:altitud")),
                  self.valor("./uo:datosEtapa/uo:ubiInicio"), "")
        meta = (float(self.valor("./uo:datosEtapa/uo:longitudEtapa")),
                float(self.valor("./uo:ubiMeta/uo:coords/uo:altitud")),
                self.valor("./uo:datosEtapa/uo:ubiFinal"), "")

        lista = [salida]
        for hito in self.raiz.findall("./uo:hitos/uo:hito", self.ns):
            lista.append(self.punto(hito, self.valor_hijo(hito, "nombre"), self.icono(hito)))
        for anonimo in self.raiz.findall("./uo:puntosAnonimos/uo:puntoAnonimo", self.ns):
            nombre = self.valor_hijo(anonimo, "nombre")
            lista.append(self.punto(anonimo, nombre if nombre in LOCALIDADES_LIBRO_RUTA else "", ""))
        lista.append(meta)

        return sorted(lista, key=lambda p: p[0])

    def valor_hijo(self, elemento, nombre):
        hijo = elemento.find("./uo:" + nombre, self.ns)
        return hijo.text if hijo is not None else ""

    def desnivel(self):
        elemento = self.raiz.find("./uo:datosEtapa/uo:desnivel", self.ns)
        return elemento.text + " " + elemento.get("unidades", "m")


class Svg:
    """Generación del archivo SVG"""

    def __init__(self, ancho, alto, anchoMostrado):
        # viewBox con las dimensiones del gráfico y tamaño mostrado proporcional (P10)
        altoMostrado = "{:g}".format(round(anchoMostrado / (ancho / alto), 1))
        self.raiz = ET.Element("svg", xmlns="http://www.w3.org/2000/svg", version="2.0",
                               viewBox="0 0 {} {}".format(ancho, alto),
                               width=str(anchoMostrado), height=str(altoMostrado))

    def addPolyline(self, puntos, estilo):
        texto = " ".join("{},{}".format(x, y) for x, y in puntos)
        ET.SubElement(self.raiz, "polyline", points=texto, style=estilo)

    def addLine(self, x1, y1, x2, y2):
        ET.SubElement(self.raiz, "line", x1=str(x1), y1=str(y1), x2=str(x2), y2=str(y2),
                      style="stroke:black;stroke-width:1")

    def addText(self, texto, x, y, estilo):
        ET.SubElement(self.raiz, "text", x=str(x), y=str(y), style=estilo).text = texto

    def addIcono(self, texto, x, y):
        """Icono del hito: recuadro con la categoría del puerto o SP para el sprint"""
        ancho = 22 if texto == "SP" else 16
        color = "green" if texto == "SP" else "darkred"
        ET.SubElement(self.raiz, "rect", x=str(round(x - ancho / 2, 1)), y=str(y - 16),
                      width=str(ancho), height="16", style="fill:" + color)
        ET.SubElement(self.raiz, "text", x=str(x), y=str(y - 3),
                      style="fill:white;font-size:12px;font-weight:bold;text-anchor:middle").text = texto

    def escribir(self, nombreArchivoSVG):
        arbol = ET.ElementTree(self.raiz)
        ET.indent(arbol)
        arbol.write(nombreArchivoSVG, encoding="UTF-8", xml_declaration=True)


class Altimetria:
    """Dibuja el perfil de la etapa"""

    TEXTO_VERTICAL = "writing-mode: tb; glyph-orientation-vertical: 0; font-size:12px"

    def __init__(self):
        self.ancho = 1000       # dimensiones del gráfico
        self.alto = 700
        self.origen = 70        # coordenada x de la salida (deja sitio a la escala vertical)
        self.suelo = 440        # coordenada y de la altitud 0
        self.escalaX = 4.8      # píxeles por kilómetro
        self.escalaY = 0.25     # píxeles por metro
        self.altitudMaxima = 1600
        self.pasoAltitud = 200  # metros entre marcas de la escala vertical
        self.pasoDistancia = 20 # kilómetros entre marcas de la escala horizontal

    def x(self, distancia):
        return round(self.origen + distancia * self.escalaX, 1)

    def y(self, altitud):
        return round(self.suelo - altitud * self.escalaY, 1)

    def escalas(self, svg, longitud):
        # Escala vertical en metros
        svg.addLine(self.origen, self.y(self.altitudMaxima), self.origen, self.suelo)
        for altitud in range(0, self.altitudMaxima + 1, self.pasoAltitud):
            svg.addLine(self.origen - 5, self.y(altitud), self.origen, self.y(altitud))
            texto = str(altitud) + (" m" if altitud == self.altitudMaxima else "")
            svg.addText(texto, self.origen - 8, self.y(altitud) + 4, "font-size:12px;text-anchor:end")

        # Escala horizontal en km
        svg.addLine(self.origen, self.suelo, self.x(longitud), self.suelo)
        marcas = [float(d) for d in range(0, int(longitud) - self.pasoDistancia // 2, self.pasoDistancia)]
        marcas.append(longitud)
        for distancia in marcas:
            svg.addLine(self.x(distancia), self.suelo, self.x(distancia), self.suelo + 5)
            texto = "{:g}".format(distancia) + (" km" if distancia == longitud else "")
            svg.addText(texto, self.x(distancia), self.suelo + 18, "font-size:12px;text-anchor:middle")

    def generar(self, archivoXML, archivoSVG):
        etapa = Etapa(archivoXML)
        puntos = etapa.puntos()
        longitud = puntos[-1][0]
        svg = Svg(self.ancho, self.alto, 640)

        # Polilínea cerrada con el suelo y rellena de rojo
        vertices = [(self.x(d), self.y(a)) for d, a, n, i in puntos]
        vertices.append((self.x(longitud), self.suelo))
        vertices.append((self.origen, self.suelo))
        vertices.append(vertices[0])
        svg.addPolyline(vertices, "fill:red;stroke:darkred;stroke-width:2")

        self.escalas(svg, longitud)

        # Iconos de los hitos sobre el perfil
        for distancia, altitud, nombre, icono in puntos:
            if icono:
                svg.addIcono(icono, self.x(distancia), self.y(altitud) - 6)

        # Nombres en vertical de la salida, la meta, los hitos y los puntos anónimos con nombre
        # (si dos puntos están en el mismo km, como el último puerto y la meta, solo se escribe el último)
        nombres = {}
        for distancia, altitud, nombre, icono in puntos:
            if nombre:
                nombres[distancia] = nombre
        for distancia, nombre in nombres.items():
            svg.addText(nombre, self.x(distancia), self.suelo + 30, self.TEXTO_VERTICAL)

        # Desnivel positivo al pie, en horizontal
        svg.addText("Desnivel positivo: " + etapa.desnivel(), self.ancho / 2, self.alto - 20,
                    "font-size:18px;font-weight:bold;text-anchor:middle")

        svg.escribir(archivoSVG)
        print("Creado el archivo", archivoSVG)


if __name__ == "__main__":
    Altimetria().generar("etapaEsquema.xml", "altimetria.svg")
