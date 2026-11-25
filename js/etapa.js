"use strict";

class Etapa {

    constructor(){
        if(!(window.File && window.FileReader && window.FileList && window.Blob)){
            alert("Este navegador NO soporta el API File y este programa no puede funcionar correctamente");
        }

        document.querySelector("main > input[type=\"file\"]").addEventListener("change", this.cargarArchivo.bind(this));
    }

    cargarArchivo(evento){
        const archivo = evento.target.files[0];
        const tipoXML = /xml/;

        if (archivo.type.match(tipoXML)) {
            const lector = new FileReader();

            lector.onload = function(){
                this.xml = lector.result;
                this.procesarXML();
            }.bind(this);

            lector.readAsText(archivo);
        }
        else {
            $("main > input[type=\"file\"]").after($("<p></p>").text("Error : ¡¡¡ Archivo no válido !!!"));
        }
    }

    procesarXML(){
        this.datos = $($.parseXML(this.xml));

        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargadorKML = new CargadorKML("xml/etapa.kml");
        cargadorKML.leerArchivoKML();

        this.limpiarSelector();
    }

    actualizarTitulo(){
        const numero = this.datos.find("datosEtapa > numero").text();
        const salida = this.datos.find("datosEtapa > ubiInicio").text();
        const meta = this.datos.find("datosEtapa > ubiFinal").text();
        const fecha = this.datos.find("datosEtapa > fecha").text().split("-").reverse().join("/");

        $("main > h2").text("Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")");
    }

    generarInformacionGeneral(){
        const datosEtapa = this.datos.find("datosEtapa");
        const longitud = datosEtapa.find("longitudEtapa");
        const desnivel = datosEtapa.find("desnivel");

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Longitud: " + longitud.text() + " " + longitud.attr("unidades")));
        lista.append($("<li></li>").text("Desnivel: " + desnivel.text() + " " + desnivel.attr("unidades")));
        lista.append($("<li></li>").text("Coordenadas de la salida: " + this.coordenadas(this.datos.find("ubiSalida > coords"))));
        lista.append($("<li></li>").text("Coordenadas de la meta: " + this.coordenadas(this.datos.find("ubiMeta > coords"))));
        lista.append($("<li></li>").text("Tiempo del ganador: " + this.tiempo(datosEtapa.find("tiempoGanador").text())));

        const referencias = $("<ul></ul>");
        this.datos.find("galeria > refs > ref").each(function(){
            const enlace = $("<a></a>").attr("href", $(this).text()).attr("target", "_blank").text($(this).text());
            referencias.append($("<li></li>").append(enlace));
        });

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Datos"));
        seccion.append(lista);
        seccion.append($("<h4></h4>").text("Referencias"));
        seccion.append(referencias);

        $("main > h2").after(seccion);
    }

    coordenadas(coords){
        return "longitud " + coords.find("longitud").text() + "º, latitud " + coords.find("latitud").text() +
            "º, altitud " + coords.find("altitud").text() + " " + coords.find("altitud").attr("unidades");
    }

    tiempo(duracion){
        const partes = duracion.match(/PT(\d+)H(\d+)M(\d+)S/);
        return partes[1] + " h " + partes[2] + " min " + partes[3] + " s";
    }

    generarClasificaciones(){
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Clasificaciones"));

        seccion.append($("<h4></h4>").text("Clasificación de la etapa"));
        seccion.append(this.clasificacion(this.datos.find("clasificacionEtapa").children(), "ciclista"));

        seccion.append($("<h4></h4>").text("Clasificación general"));
        seccion.append(this.clasificacion(this.datos.find("clasificacionGeneral").children(), "ciclista"));

        seccion.append($("<h4></h4>").text("Clasificación general por equipos"));
        seccion.append(this.clasificacion(this.datos.find("clasificacionEquipos").children(), "equipo"));

        $("main > section:last").after(seccion);
    }

    clasificacion(puestos, participante){
        const lista = $("<ol></ol>");

        puestos.each(function(){
            const diferencia = $(this).find("diferencia");
            let texto = $(this).find(participante).text();

            if (diferencia.length > 0) {
                texto += " (+" + diferencia.text() + " " + diferencia.attr("unidades") + ")";
            }

            lista.append($("<li></li>").text(texto));
        });

        return lista;
    }

    generarMultimedia(){
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        this.datos.find("galeria > fotos > foto").each(function(indice){
            seccion.append($("<img />").attr("src", $(this).text()).attr("alt", "Fotografía " + (indice + 1) + " de la etapa"));
        });

        this.datos.find("galeria > videos > video").each(function(){
            const video = $("<video></video>").attr("controls", "controls");
            video.append($("<source />").attr("src", $(this).text()).attr("type", "video/mp4"));
            seccion.append(video);
        });

        this.datos.find("galeria > sonidos > sonido").each(function(){
            const audio = $("<audio></audio>").attr("controls", "controls");
            audio.append($("<source />").attr("src", $(this).text()).attr("type", "audio/mpeg"));
            seccion.append(audio);
        });

        $("main > section:last").after(seccion);
    }

    generarAltimetria(){
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        seccion.append($("<img />").attr("src", "xml/altimetria.svg").attr("alt", "Gráfico de la altimetría de la etapa"));

        $("main > section:last").after(seccion);
    }

    limpiarSelector(){
        $("main > label").remove();
        $("main > input[type=\"file\"]").remove();
    }

}

class CargadorKML {

    constructor(ruta_kml){
        this.ruta_kml = ruta_kml;
    }

    leerArchivoKML(){
        fetch(this.ruta_kml)
            .then(respuesta => {
                if (!respuesta.ok) {
                    throw new Error("Error al leer el archivo KML: " + respuesta.status);
                }
                return respuesta.text();
            })
            .then(texto => {
                this.xml = texto;
                this.procesarArchivoKML();
                this.insertarCapaKML();
            })
            .catch(error => {
                $("main").append($("<p></p>").text(error.message));
            });
    }

    procesarArchivoKML(){
        const documento = new DOMParser().parseFromString(this.xml, "application/xml");

        this.puntos_kml = [];
        documento.querySelectorAll("Placemark > Point > coordinates").forEach(coordenadas => {
            const valores = coordenadas.textContent.trim().split(",");
            this.puntos_kml.push([Number(valores[1]), Number(valores[0])]);
        });

        this.salida = this.puntos_kml[0];
    }

    insertarCapaKML(){
        const contenedor = document.createElement("div");

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Mapa dinámico"));
        seccion.append(contenedor);
        $("main > section:last").after(seccion);

        const mapa = L.map(contenedor).setView(this.salida, 9);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a>"
        }).addTo(mapa);

        L.marker(this.salida, { alt: "Salida de la etapa", title: "Salida de la etapa" }).addTo(mapa);

        L.polyline(this.puntos_kml, { color: "red", weight: 4 }).addTo(mapa);
    }

}

const etapa = new Etapa();
